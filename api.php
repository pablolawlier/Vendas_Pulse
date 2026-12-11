<?php
require __DIR__.'/security.php';$currentUser=requireLogin(true);ensureInstalled();$pdo=db();createSecuritySchema($pdo);
$action=isset($_GET['action'])?$_GET['action']:'dashboard';
if($currentUser['role']==='seller')$_GET['seller']=$currentUser['seller_name'];
if($action==='goals'||$action==='save_goal')createSalesGoalsSchema($pdo);
if($action==='save_goal'){
 requireRole(array('admin','manager','supervisor'),true);verifyCsrf();
 if($_SERVER['REQUEST_METHOD']!=='POST')jsonResponse(array('error'=>'Método não permitido.'),405);
 $month=isset($_POST['month'])?trim($_POST['month']):'';$scope=isset($_POST['scope'])?trim($_POST['scope']):'';$scopeKey=isset($_POST['scope_key'])?trim($_POST['scope_key']):'';$target=isset($_POST['target'])?(float)str_replace(',','.',$_POST['target']):0;
 if(!preg_match('/^\d{4}-\d{2}$/',$month)||!in_array($scope,array('company','branch','seller'),true)||$target<0)jsonResponse(array('error'=>'Dados da meta inválidos.'),400);
 if($scope==='company')$scopeKey='ALL';
 if($scope==='branch'&&$scopeKey!==''){$branchLookup=$pdo->prepare("SELECT DISTINCT branch_code FROM sales_orders WHERE branch_code=? OR CAST(branch_code AS UNSIGNED)=CAST(? AS UNSIGNED) ORDER BY branch_code LIMIT 1");$branchLookup->execute(array($scopeKey,$scopeKey));$normalizedBranch=$branchLookup->fetchColumn();if($normalizedBranch!==false)$scopeKey=$normalizedBranch;}
 if($scopeKey==='')jsonResponse(array('error'=>'Selecione a filial ou o vendedor.'),400);
 $goalDate=$month.'-01';
 if($target==0){$delete=$pdo->prepare('DELETE FROM sales_goals WHERE goal_month=? AND scope=? AND scope_key=?');$delete->execute(array($goalDate,$scope,$scopeKey));auditLog('goal_deleted','goal',$month.'|'.$scope.'|'.$scopeKey);jsonResponse(array('success'=>true,'deleted'=>true));}
 $save=$pdo->prepare("INSERT INTO sales_goals(goal_month,scope,scope_key,target_amount,created_at,updated_at) VALUES(?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE target_amount=VALUES(target_amount),updated_at=NOW()");$save->execute(array($goalDate,$scope,$scopeKey,round($target,2)));auditLog('goal_saved','goal',$month.'|'.$scope.'|'.$scopeKey,array('target'=>round($target,2)));jsonResponse(array('success'=>true,'target'=>round($target,2)));
}
$cacheVersion=datasetVersion($pdo);
if($action==='goals')$cacheVersion.='-'.$pdo->query("SELECT COALESCE(MAX(UNIX_TIMESTAMP(updated_at)),0) FROM sales_goals")->fetchColumn().'-'.$pdo->query("SELECT COUNT(*) FROM sales_goals")->fetchColumn();
$cacheParams=$_GET;$cacheParams['_access']=$currentUser['id'].'|'.$currentUser['role'].'|'.($currentUser['seller_name']?:'');$cacheKey=apiCacheKey($action,$cacheParams,$cacheVersion);
if(empty($_GET['refresh'])){$cached=apiCacheRead($cacheKey);if($cached!==false)rawJsonResponse($cached);}
$cacheLock=apiCacheLock($cacheKey);
if(empty($_GET['refresh'])){$cached=apiCacheRead($cacheKey);if($cached!==false){apiCacheUnlock($cacheLock);rawJsonResponse($cached);}}
if($action==='meta'){
 $range=$pdo->query('SELECT MIN(order_date) min_date,MAX(order_date) max_date,COUNT(*) items,COUNT(DISTINCT order_number) orders FROM sales_items')->fetch();
 $sellers=$currentUser['role']==='seller'?array($currentUser['seller_name']):$pdo->query('SELECT DISTINCT seller_name FROM sales_items ORDER BY seller_name')->fetchAll(PDO::FETCH_COLUMN);
 $statuses=$pdo->query('SELECT DISTINCT status FROM sales_items WHERE status<>\'\' ORDER BY status')->fetchAll(PDO::FETCH_COLUMN);
 $imports=$currentUser['role']==='admin'?$pdo->query('SELECT id,file_name,status,rows_read,rows_inserted,rows_duplicated,created_at,finished_at FROM imports ORDER BY id DESC LIMIT 10')->fetchAll():array();
 $payload=array('range'=>$range,'sellers'=>$sellers,'statuses'=>$statuses,'imports'=>$imports,'user'=>$currentUser,'csrf'=>csrfToken());$json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
ensureSalesOrders($pdo);
if($action==='product_intelligence'){
 if($currentUser['role']==='seller')jsonResponse(array('error'=>'Inteligência geral de produtos disponível para gerência.'),403);
 $referenceDate=$pdo->query('SELECT MAX(order_date) FROM sales_items')->fetchColumn();$reference=new DateTime($referenceDate);$currentStart=clone $reference;$currentStart->modify('-29 days');$previousStart=clone $reference;$previousStart->modify('-59 days');$previousEnd=clone $currentStart;$previousEnd->modify('-1 day');
 $productQuery=$pdo->prepare("SELECT product_code code,SUM(item_total) revenue,SUM(quantity) quantity,COUNT(DISTINCT order_number) orders,MIN(order_date) first_order,MAX(order_date) last_order,SUM(CASE WHEN order_date>=? THEN item_total ELSE 0 END) current_revenue,SUM(CASE WHEN order_date>=? AND order_date<=? THEN item_total ELSE 0 END) previous_revenue FROM sales_items GROUP BY product_code ORDER BY revenue DESC");
 $productQuery->execute(array($currentStart->format('Y-m-d'),$previousStart->format('Y-m-d'),$previousEnd->format('Y-m-d')));$products=$productQuery->fetchAll();$catalogRows=$pdo->query("SELECT s.product_code code,s.product_description name,s.supplier_name supplier FROM sales_items s JOIN (SELECT product_code,MAX(id) id FROM sales_items GROUP BY product_code) latest ON latest.id=s.id")->fetchAll();$catalog=array();foreach($catalogRows as $catalogRow)$catalog[$catalogRow['code']]=$catalogRow;$totalRevenue=0;foreach($products as &$product){$product['name']=isset($catalog[$product['code']])?$catalog[$product['code']]['name']:'';$product['supplier']=isset($catalog[$product['code']])?$catalog[$product['code']]['supplier']:'';$totalRevenue+=(float)$product['revenue'];}unset($product);
 $cumulative=0;$abc=array('A'=>array('class'=>'A','products'=>0,'revenue'=>0),'B'=>array('class'=>'B','products'=>0,'revenue'=>0),'C'=>array('class'=>'C','products'=>0,'revenue'=>0));$summary=array('products'=>count($products),'active_30'=>0,'dormant_30'=>0,'growing'=>0,'declining'=>0,'revenue'=>round($totalRevenue,2));
 $productNames=array();
 foreach($products as &$product){$revenue=(float)$product['revenue'];$before=$totalRevenue>0?$cumulative/$totalRevenue:0;$class=$before<.8?'A':($before<.95?'B':'C');$cumulative+=$revenue;$abc[$class]['products']++;$abc[$class]['revenue']+=$revenue;$product['abc']=$class;$product['days_since']=(int)((new DateTime($product['last_order']))->diff($reference)->days);$current=(float)$product['current_revenue'];$previous=(float)$product['previous_revenue'];$product['growth']=$previous>0?round(($current-$previous)/$previous*100,2):null;if($current>0)$summary['active_30']++;else $summary['dormant_30']++;if($previous>0&&$current>$previous)$summary['growing']++;if($previous>0&&$current<$previous)$summary['declining']++;$productNames[$product['code']]=$product['name'];}
 unset($product);foreach($abc as &$abcRow){$abcRow['revenue']=round($abcRow['revenue'],2);$abcRow['share']=$totalRevenue>0?round($abcRow['revenue']/$totalRevenue*100,2):0;}unset($abcRow);
 $recentProducts=$products;usort($recentProducts,function($a,$b){return (float)$a['current_revenue']===(float)$b['current_revenue']?0:((float)$a['current_revenue']<(float)$b['current_revenue']?1:-1);});$topCodes=array();foreach(array_slice($recentProducts,0,60) as $recentProduct)if((float)$recentProduct['current_revenue']>0)$topCodes[]=$recentProduct['code'];$pairs=array();
 if($topCodes){$pairPlaceholders=implode(',',array_fill(0,count($topCodes),'?'));$basketSql="SELECT DISTINCT order_number,product_code FROM sales_items FORCE INDEX(idx_date) WHERE order_date>=? AND product_code IN ($pairPlaceholders) ORDER BY order_number,product_code";$basketStatement=$pdo->prepare($basketSql);$basketStatement->execute(array_merge(array($currentStart->format('Y-m-d')),$topCodes));$basketRows=$basketStatement->fetchAll();$ordersMap=array();foreach($basketRows as $basketRow)$ordersMap[$basketRow['order_number']][]=$basketRow['product_code'];$pairCounts=array();foreach($ordersMap as $codes){$countCodes=count($codes);for($i=0;$i<$countCodes;$i++)for($k=$i+1;$k<$countCodes;$k++){$pairKey=$codes[$i]."\x1F".$codes[$k];if(!isset($pairCounts[$pairKey]))$pairCounts[$pairKey]=0;$pairCounts[$pairKey]++;}}arsort($pairCounts);foreach(array_slice($pairCounts,0,15,true) as $pairKey=>$orders){if($orders<2)continue;$codePair=explode("\x1F",$pairKey,2);$pairs[]=array('code_a'=>$codePair[0],'code_b'=>$codePair[1],'orders'=>$orders);}}
 foreach($pairs as &$pair){$pair['name_a']=isset($productNames[$pair['code_a']])?$productNames[$pair['code_a']]:'Produto '.$pair['code_a'];$pair['name_b']=isset($productNames[$pair['code_b']])?$productNames[$pair['code_b']]:'Produto '.$pair['code_b'];}unset($pair);
 $totalClients=(int)$pdo->query("SELECT COUNT(DISTINCT customer_document) FROM sales_orders")->fetchColumn();$supplierStatement=$pdo->prepare("SELECT supplier_document document,SUM(item_total) revenue,SUM(CASE WHEN order_date>=? THEN item_total ELSE 0 END) current_revenue,SUM(CASE WHEN order_date>=? AND order_date<=? THEN item_total ELSE 0 END) previous_revenue,MAX(order_date) last_order FROM sales_items GROUP BY supplier_document ORDER BY revenue DESC LIMIT 20");$supplierStatement->execute(array($currentStart->format('Y-m-d'),$previousStart->format('Y-m-d'),$previousEnd->format('Y-m-d')));$suppliers=$supplierStatement->fetchAll();$supplierNames=$pdo->query("SELECT s.supplier_document document,s.supplier_name name FROM sales_items s JOIN (SELECT supplier_document,MAX(id) id FROM sales_items GROUP BY supplier_document) latest ON latest.id=s.id")->fetchAll();$supplierNameMap=array();foreach($supplierNames as $supplierName)$supplierNameMap[$supplierName['document']]=$supplierName['name'];$supplierCoverage=$pdo->prepare("SELECT COUNT(DISTINCT customer_document) clients,COUNT(DISTINCT product_code) products FROM sales_items WHERE supplier_document=?");foreach($suppliers as &$supplier){$supplier['name']=isset($supplierNameMap[$supplier['document']])?$supplierNameMap[$supplier['document']]:'';$supplierCoverage->execute(array($supplier['document']));$coverage=$supplierCoverage->fetch();$supplier['clients']=(int)$coverage['clients'];$supplier['products']=(int)$coverage['products'];$supplier['penetration']=$totalClients>0?round($supplier['clients']/$totalClients*100,2):0;$supplier['potential_clients']=max(0,$totalClients-$supplier['clients']);$previous=(float)$supplier['previous_revenue'];$supplier['growth']=$previous>0?round(((float)$supplier['current_revenue']-$previous)/$previous*100,2):null;}unset($supplier);
 $payload=array('reference_date'=>$referenceDate,'period'=>array('current_from'=>$currentStart->format('Y-m-d'),'current_to'=>$referenceDate,'previous_from'=>$previousStart->format('Y-m-d'),'previous_to'=>$previousEnd->format('Y-m-d')),'summary'=>$summary,'abc'=>array_values($abc),'products'=>$products,'pairs'=>$pairs,'suppliers'=>$suppliers);
 $json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
if($action==='goals'){
 $referenceDate=$pdo->query('SELECT MAX(order_date) FROM sales_orders')->fetchColumn();$defaultMonth=substr($referenceDate,0,7);$month=isset($_GET['month'])?trim($_GET['month']):$defaultMonth;if(!preg_match('/^\d{4}-\d{2}$/',$month))$month=$defaultMonth;
 $monthStart=$month.'-01';$startDate=new DateTime($monthStart);$nextDate=clone $startDate;$nextDate->modify('+1 month');$monthEnd=(clone $nextDate)->modify('-1 day')->format('Y-m-d');$daysInMonth=(int)$startDate->format('t');
 $goalQuery=function($sql,$params=array())use($pdo){$statement=$pdo->prepare($sql);$statement->execute($params);return $statement->fetchAll();};
 $dataRange=$goalQuery("SELECT MIN(order_date) min_date,MAX(order_date) max_date FROM sales_orders WHERE order_date>=? AND order_date<?",array($monthStart,$nextDate->format('Y-m-d')))[0];$monthMax=$dataRange['max_date'];
 $elapsedDays=$monthMax?(int)substr($monthMax,8,2):0;if($month<$defaultMonth)$elapsedDays=$daysInMonth;$isPartial=$elapsedDays>0&&$elapsedDays<$daysInMonth;$remainingDays=max(0,$daysInMonth-$elapsedDays);
 $actualRow=$goalQuery("SELECT COALESCE(SUM(revenue),0) actual,COUNT(*) orders,COUNT(DISTINCT customer_document) clients FROM sales_orders WHERE order_date>=? AND order_date<?",array($monthStart,$nextDate->format('Y-m-d')))[0];
 $goalStatement=$pdo->prepare("SELECT scope,scope_key,target_amount FROM sales_goals WHERE goal_month=?");$goalStatement->execute(array($monthStart));$goalRows=$goalStatement->fetchAll();$goalMap=array('company'=>array(),'branch'=>array(),'seller'=>array());foreach($goalRows as $goal)$goalMap[$goal['scope']][$goal['scope_key']]=(float)$goal['target_amount'];
 $target=isset($goalMap['company']['ALL'])?$goalMap['company']['ALL']:0;$targetSource=$target>0?'company':'none';if($target<=0&&$goalMap['branch']){$target=array_sum($goalMap['branch']);$targetSource='branches';}if($target<=0&&$goalMap['seller']){$target=array_sum($goalMap['seller']);$targetSource='sellers';}
 $actual=(float)$actualRow['actual'];$projection=$elapsedDays>0?($elapsedDays===$daysInMonth?$actual:$actual/$elapsedDays*$daysInMonth):0;$attainment=$target>0?$actual/$target*100:null;$requiredDaily=$target>0&&$remainingDays>0?max(0,$target-$actual)/$remainingDays:0;
 $branches=$goalQuery("SELECT branch_code label,SUM(revenue) actual,COUNT(*) orders FROM sales_orders WHERE order_date>=? AND order_date<? GROUP BY branch_code ORDER BY actual DESC",array($monthStart,$nextDate->format('Y-m-d')));
 foreach($branches as &$branch){$branch['target']=isset($goalMap['branch'][$branch['label']])?$goalMap['branch'][$branch['label']]:0;$branch['attainment']=$branch['target']>0?(float)$branch['actual']/$branch['target']*100:null;}unset($branch);
 $sellers=$goalQuery("SELECT seller_name label,SUM(revenue) actual,COUNT(*) orders FROM sales_orders WHERE order_date>=? AND order_date<? GROUP BY seller_name ORDER BY actual DESC",array($monthStart,$nextDate->format('Y-m-d')));
 foreach($sellers as &$sellerRow){$sellerActual=(float)$sellerRow['actual'];$sellerRow['target']=isset($goalMap['seller'][$sellerRow['label']])?$goalMap['seller'][$sellerRow['label']]:0;$sellerRow['attainment']=$sellerRow['target']>0?$sellerActual/$sellerRow['target']*100:null;$sellerRow['projection']=$elapsedDays>0?($elapsedDays===$daysInMonth?$sellerActual:$sellerActual/$elapsedDays*$daysInMonth):0;$sellerRow['required_daily']=$sellerRow['target']>0&&$remainingDays>0?max(0,$sellerRow['target']-$sellerActual)/$remainingDays:0;}unset($sellerRow);
 $allBranches=$pdo->query("SELECT DISTINCT branch_code FROM sales_orders WHERE branch_code<>'' ORDER BY branch_code")->fetchAll(PDO::FETCH_COLUMN);$allSellers=$pdo->query("SELECT DISTINCT seller_name FROM sales_orders ORDER BY seller_name")->fetchAll(PDO::FETCH_COLUMN);$months=$pdo->query("SELECT DISTINCT DATE_FORMAT(order_date,'%Y-%m') month FROM sales_orders ORDER BY month DESC")->fetchAll(PDO::FETCH_COLUMN);
 $summary=array('actual'=>round($actual,2),'target'=>round($target,2),'target_source'=>$targetSource,'attainment'=>$attainment===null?null:round($attainment,2),'projection'=>round($projection,2),'required_daily'=>round($requiredDaily,2),'orders'=>(int)$actualRow['orders'],'clients'=>(int)$actualRow['clients']);
 if($currentUser['role']==='seller'){$own=array_values(array_filter($sellers,function($row)use($currentUser){return $row['label']===$currentUser['seller_name'];}));$sellers=$own;$branches=array();$allBranches=array();$allSellers=array($currentUser['seller_name']);if($own){$row=$own[0];$summary=array('actual'=>round((float)$row['actual'],2),'target'=>round((float)$row['target'],2),'target_source'=>'seller','attainment'=>$row['attainment']===null?null:round((float)$row['attainment'],2),'projection'=>round((float)$row['projection'],2),'required_daily'=>round((float)$row['required_daily'],2),'orders'=>(int)$row['orders'],'clients'=>0);}}
 $payload=array('month'=>$month,'reference_date'=>$referenceDate,'month_max_date'=>$monthMax,'days_in_month'=>$daysInMonth,'elapsed_days'=>$elapsedDays,'remaining_days'=>$remainingDays,'is_partial'=>$isPartial,'summary'=>$summary,'goals'=>$goalRows,'branches'=>$branches,'sellers'=>$sellers,'options'=>array('branches'=>$allBranches,'sellers'=>$allSellers,'months'=>$months));
 $json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
if($action==='pending_management'){
 captureOrderStatusHistory($pdo);
 $referenceDate=$pdo->query('SELECT MAX(order_date) FROM sales_orders')->fetchColumn();
 $pendingSeller=$currentUser['role']==='seller'?$currentUser['seller_name']:'';$pendingStatement=$pdo->prepare("SELECT order_number,order_date,customer_document,customer_name,seller_name,branch_code,route,revenue,items,line_count,DATEDIFF('$referenceDate',order_date) age_days FROM sales_orders WHERE UPPER(status)='PENDENTE'".($pendingSeller!==''?" AND seller_name=?":"")." ORDER BY age_days DESC,revenue DESC");$pendingStatement->execute($pendingSeller!==''?array($pendingSeller):array());$pendingRows=$pendingStatement->fetchAll();
 $summary=array('orders'=>0,'revenue'=>0,'overdue_3'=>0,'overdue_7'=>0,'overdue_3_revenue'=>0,'overdue_7_revenue'=>0,'average_age'=>0,'invoice_rate'=>0,'average_invoice_days'=>0,'tracked_conversions'=>0,'tracked_conversion_days'=>null);
 $ageTotal=0;$aging=array('0_3'=>array('label'=>'0–3 dias','orders'=>0,'revenue'=>0),'4_7'=>array('label'=>'4–7 dias','orders'=>0,'revenue'=>0),'8_15'=>array('label'=>'8–15 dias','orders'=>0,'revenue'=>0),'16_plus'=>array('label'=>'16+ dias','orders'=>0,'revenue'=>0));
 $sellerMap=array();$customerMap=array();
 foreach($pendingRows as &$row){
  $age=(int)$row['age_days'];$revenue=(float)$row['revenue'];$summary['orders']++;$summary['revenue']+=$revenue;$ageTotal+=$age;
  if($age>3){$summary['overdue_3']++;$summary['overdue_3_revenue']+=$revenue;}if($age>7){$summary['overdue_7']++;$summary['overdue_7_revenue']+=$revenue;}
  $bucket=$age<=3?'0_3':($age<=7?'4_7':($age<=15?'8_15':'16_plus'));$aging[$bucket]['orders']++;$aging[$bucket]['revenue']+=$revenue;
  $row['alert']=$age>7?'critical':($age>3?'attention':'normal');
  $seller=$row['seller_name']?:'NÃO INFORMADO';if(!isset($sellerMap[$seller]))$sellerMap[$seller]=array('seller'=>$seller,'orders'=>0,'revenue'=>0,'overdue_7'=>0);$sellerMap[$seller]['orders']++;$sellerMap[$seller]['revenue']+=$revenue;if($age>7)$sellerMap[$seller]['overdue_7']++;
  $document=$row['customer_document']?:'SEM DOCUMENTO';if(!isset($customerMap[$document]))$customerMap[$document]=array('document'=>$document,'name'=>$row['customer_name'],'seller'=>$seller,'orders'=>0,'revenue'=>0,'max_age'=>0);$customerMap[$document]['orders']++;$customerMap[$document]['revenue']+=$revenue;$customerMap[$document]['max_age']=max($customerMap[$document]['max_age'],$age);
 }
 unset($row);$summary['average_age']=$summary['orders']?round($ageTotal/$summary['orders'],1):0;
 $statusCounts=$pdo->query("SELECT COUNT(*) total,SUM(CASE WHEN UPPER(status)='EMITIDO' THEN 1 ELSE 0 END) emitted FROM sales_orders")->fetch();$summary['invoice_rate']=$statusCounts['total']?round(100*(float)$statusCounts['emitted']/(float)$statusCounts['total'],2):0;
 $invoiceTime=$pdo->query("SELECT AVG(invoice_days) average_days FROM (SELECT order_number,DATEDIFF(MAX(invoice_date),MIN(order_date)) invoice_days FROM sales_items WHERE invoice_date IS NOT NULL GROUP BY order_number) invoiced_orders")->fetch();$summary['average_invoice_days']=round((float)$invoiceTime['average_days'],2);
 $tracked=$pdo->query("SELECT COUNT(*) conversions,AVG(TIMESTAMPDIFF(HOUR,p.observed_at,e.observed_at)/24) average_days FROM order_status_history p JOIN order_status_history e ON e.order_number=p.order_number AND e.status='EMITIDO' AND e.observed_at>=p.observed_at WHERE p.status='PENDENTE'")->fetch();$summary['tracked_conversions']=(int)$tracked['conversions'];$summary['tracked_conversion_days']=$tracked['average_days']===null?null:round((float)$tracked['average_days'],2);
 $sellers=array_values($sellerMap);usort($sellers,function($a,$b){return $a['revenue']==$b['revenue']?0:($a['revenue']<$b['revenue']?1:-1);});
 $customers=array_values($customerMap);usort($customers,function($a,$b){return $a['revenue']==$b['revenue']?0:($a['revenue']<$b['revenue']?1:-1);});
 $summary['revenue']=round($summary['revenue'],2);$summary['overdue_3_revenue']=round($summary['overdue_3_revenue'],2);$summary['overdue_7_revenue']=round($summary['overdue_7_revenue'],2);
 foreach($aging as &$bucketRow)$bucketRow['revenue']=round($bucketRow['revenue'],2);unset($bucketRow);
 foreach($sellers as &$sellerRow)$sellerRow['revenue']=round($sellerRow['revenue'],2);unset($sellerRow);
 foreach($customers as &$customerRow)$customerRow['revenue']=round($customerRow['revenue'],2);unset($customerRow);
 $payload=array('reference_date'=>$referenceDate,'summary'=>$summary,'aging'=>array_values($aging),'sellers'=>$sellers,'customers'=>$customers,'orders'=>$pendingRows);
 $json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
if($action==='client_profile'){
 $document=isset($_GET['document'])?trim($_GET['document']):'';
 if($document===''){apiCacheUnlock($cacheLock);jsonResponse(array('error'=>'Cliente não informado.'),400);}
 if($currentUser['role']==='seller'){$ownership=$pdo->prepare("SELECT 1 FROM sales_orders WHERE customer_document=? AND seller_name=? LIMIT 1");$ownership->execute(array($document,$currentUser['seller_name']));if(!$ownership->fetchColumn()){apiCacheUnlock($cacheLock);jsonResponse(array('error'=>'Cliente fora da sua carteira.'),403);}}
 $runProfileQuery=function($sql,$params=array())use($pdo){$statement=$pdo->prepare($sql);$statement->execute($params);return $statement->fetchAll();};
 $referenceDate=$pdo->query('SELECT MAX(order_date) FROM sales_orders')->fetchColumn();
 $summaryRows=$runProfileQuery("SELECT customer_document document,MAX(customer_name) name,MIN(order_date) first_order,MAX(order_date) last_order,COUNT(*) orders,SUM(revenue) revenue,AVG(revenue) ticket,SUM(items) items,SUM(line_count) line_count,SUM(CASE WHEN UPPER(status)='PENDENTE' THEN revenue ELSE 0 END) pending_revenue,SUM(CASE WHEN UPPER(status)='PENDENTE' THEN 1 ELSE 0 END) pending_orders FROM sales_orders WHERE customer_document=? GROUP BY customer_document",array($document));
 if(!$summaryRows){apiCacheUnlock($cacheLock);jsonResponse(array('error'=>'Cliente não encontrado.'),404);}
 $summary=$summaryRows[0];$summary['days_since']=(int)((new DateTime($summary['last_order']))->diff(new DateTime($referenceDate))->days);
 $sellerRows=$runProfileQuery("SELECT seller_name FROM sales_orders WHERE customer_document=? ORDER BY order_date DESC,order_number DESC LIMIT 1",array($document));$summary['seller']=$sellerRows?$sellerRows[0]['seller_name']:'';
 $monthly=$runProfileQuery("SELECT DATE_FORMAT(order_date,'%Y-%m') month,SUM(revenue) revenue,COUNT(*) orders FROM sales_orders WHERE customer_document=? GROUP BY DATE_FORMAT(order_date,'%Y-%m') ORDER BY month",array($document));
 $statusRows=$runProfileQuery("SELECT status label,COUNT(*) orders,SUM(revenue) revenue FROM sales_orders WHERE customer_document=? GROUP BY status ORDER BY revenue DESC",array($document));
 $recentOrders=$runProfileQuery("SELECT order_number,order_date,status,revenue,items,line_count FROM sales_orders WHERE customer_document=? ORDER BY order_date DESC,order_number DESC LIMIT 15",array($document));
 $products=$runProfileQuery("SELECT product_code code,MAX(product_description) name,SUM(item_total) revenue,SUM(quantity) quantity,COUNT(DISTINCT order_number) orders,MAX(order_date) last_order FROM sales_items WHERE customer_document=? GROUP BY product_code ORDER BY revenue DESC LIMIT 10",array($document));
 $suppliers=$runProfileQuery("SELECT supplier_document document,MAX(supplier_name) name,SUM(item_total) revenue,SUM(quantity) quantity,COUNT(DISTINCT order_number) orders FROM sales_items WHERE customer_document=? GROUP BY supplier_document ORDER BY revenue DESC LIMIT 8",array($document));
 $customerBase=$pdo->query("SELECT customer_document,DATEDIFF('$referenceDate',MAX(order_date)) recency,COUNT(*) frequency,SUM(revenue) monetary FROM sales_orders GROUP BY customer_document")->fetchAll();
 $selected=array('recency'=>$summary['days_since'],'frequency'=>(int)$summary['orders'],'monetary'=>(float)$summary['revenue']);$population=max(1,count($customerBase)-1);
 $betterRecency=0;$lowerFrequency=0;$lowerMonetary=0;
 foreach($customerBase as $customer){if((int)$customer['recency']>$selected['recency'])$betterRecency++;if((int)$customer['frequency']<$selected['frequency'])$lowerFrequency++;if((float)$customer['monetary']<$selected['monetary'])$lowerMonetary++;}
 $rScore=min(5,1+(int)floor(5*$betterRecency/$population));$fScore=min(5,1+(int)floor(5*$lowerFrequency/$population));$mScore=min(5,1+(int)floor(5*$lowerMonetary/$population));
 if($rScore>=4&&$fScore>=4&&$mScore>=4)$segment='CAMPEÃO';
 elseif($rScore>=3&&$fScore>=3)$segment='FIEL';
 elseif($rScore>=4&&$fScore<=2)$segment='NOVO / PROMISSOR';
 elseif($rScore<=2&&$fScore>=3)$segment='EM RISCO';
 elseif($rScore===1)$segment='INATIVO';
 else $segment='DESENVOLVER';
 $rfm=array('recency'=>$rScore,'frequency'=>$fScore,'monetary'=>$mScore,'score'=>$rScore+$fScore+$mScore,'segment'=>$segment);
 $payload=array('reference_date'=>$referenceDate,'summary'=>$summary,'rfm'=>$rfm,'monthly'=>$monthly,'statuses'=>$statusRows,'recent_orders'=>$recentOrders,'products'=>$products,'suppliers'=>$suppliers);
 $json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
if($action==='opportunities'){
 $referenceDate=$pdo->query('SELECT MAX(order_date) FROM sales_orders')->fetchColumn();
 $seller=isset($_GET['seller'])?trim($_GET['seller']):'';
 $sellerSql=$seller!==''?' AND seller_name=?':'';
 $excludedCustomer=strtoupper(trim(config()['intercompany_customer']??''));$excludedSql=$excludedCustomer!==''?' AND UPPER(TRIM(customer_name))<>?':'';$statement=$pdo->prepare("SELECT customer_document document,MAX(customer_name) name,MAX(seller_name) seller,MIN(order_date) first_order,MAX(order_date) last_order,COUNT(*) orders,SUM(revenue) revenue,AVG(revenue) ticket,DATEDIFF(?,MAX(order_date)) days_since,GREATEST(1,TIMESTAMPDIFF(MONTH,MIN(order_date),MAX(order_date))+1) active_months FROM sales_orders WHERE 1=1$excludedSql$sellerSql GROUP BY customer_document");
 $opportunityParams=array($referenceDate);if($excludedCustomer!=='')$opportunityParams[]=$excludedCustomer;if($seller!=='')$opportunityParams[]=$seller;
 $statement->execute($opportunityParams);$customerRows=$statement->fetchAll();
 $rows=array();$summary=array('total'=>0,'high'=>0,'medium'=>0,'inactive'=>0,'at_risk'=>0,'one_time'=>0,'potential'=>0);
 foreach($customerRows as $row){
  $days=(int)$row['days_since'];$orders=(int)$row['orders'];$revenue=(float)$row['revenue'];$ticket=(float)$row['ticket'];$months=max(1,(int)$row['active_months']);
  $type='';$priority='medium';
  if($days>=60){$type='inactive';$priority=$revenue>=20000?'high':'medium';}
  elseif($days>=31){$type='at_risk';$priority=$revenue>=30000?'high':'medium';}
  elseif($orders===1){$type='one_time';$priority=$ticket>=3000?'high':'medium';}
  if($type==='')continue;
  $potential=$type==='one_time'?$ticket:max($ticket,$revenue/$months);
  $row['type']=$type;$row['priority']=$priority;$row['potential']=round($potential,2);
  $rows[]=$row;$summary['total']++;$summary[$priority]++;
  if($days>=60)$summary['inactive']++;elseif($days>=31)$summary['at_risk']++;
  if($orders===1)$summary['one_time']++;
  $summary['potential']+=$potential;
 }
 usort($rows,function($a,$b){if($a['priority']!==$b['priority'])return $a['priority']==='high'?-1:1;if((float)$a['potential']===(float)$b['potential'])return 0;return (float)$a['potential']<(float)$b['potential']?1:-1;});
 $summary['potential']=round($summary['potential'],2);
 $payload=array('reference_date'=>$referenceDate,'summary'=>$summary,'opportunities'=>$rows);
 $json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
}
$where=array('1=1');$params=array();
if(!empty($_GET['from'])){$where[]='order_date>=?';$params[]=$_GET['from'];}if(!empty($_GET['to'])){$where[]='order_date<=?';$params[]=$_GET['to'];}
if(!empty($_GET['seller'])){$where[]='seller_name=?';$params[]=$_GET['seller'];}if(!empty($_GET['status'])){$where[]='status=?';$params[]=$_GET['status'];}
$w=implode(' AND ',$where);
function queryAll($pdo,$sql,$params){$s=$pdo->prepare($sql);$s->execute($params);return $s->fetchAll();}
$base=" FROM sales_orders WHERE $w";$itemsBase=" FROM sales_items WHERE $w";
$summary=queryAll($pdo,"SELECT COALESCE(SUM(revenue),0) AS revenue,COALESCE(SUM(line_count),0) AS line_count,COALESCE(SUM(items),0) AS items,COUNT(*) AS orders,COUNT(DISTINCT customer_document) AS clients,COUNT(DISTINCT seller_name) AS sellers,COALESCE(SUM(CASE WHEN UPPER(status)='PENDENTE' THEN revenue ELSE 0 END),0) pending_revenue,COALESCE(SUM(CASE WHEN UPPER(status)='EMITIDO' THEN revenue ELSE 0 END),0) invoiced_revenue".$base,$params)[0];
$orders=(int)$summary['orders'];$summary['ticket']=$orders?(float)$summary['revenue']/$orders:0;
$summary['units_per_order']=$orders?(float)$summary['items']/$orders:0;
$summary['skus_per_order']=$orders?(float)$summary['line_count']/$orders:0;
$summary['pending_revenue']=(float)$summary['pending_revenue'];
$summary['invoiced_revenue']=(float)$summary['invoiced_revenue'];
$repeat=queryAll($pdo,"SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN order_count>1 THEN 1 ELSE 0 END),0) recurring FROM (SELECT customer_document,COUNT(DISTINCT order_number) order_count".$base." GROUP BY customer_document) customer_orders",$params)[0];
$summary['recurring_customers']=(int)$repeat['recurring'];
$summary['recurrence_rate']=$repeat['total']?(float)$repeat['recurring']/(float)$repeat['total']*100:0;
$summary['previous_revenue']=0;$summary['growth']=null;
if(!empty($_GET['from'])&&!empty($_GET['to'])){
 $start=DateTime::createFromFormat('Y-m-d',$_GET['from']);$end=DateTime::createFromFormat('Y-m-d',$_GET['to']);
 if($start&&$end&&$end>=$start){$days=(int)$start->diff($end)->days+1;$prevTo=clone $start;$prevTo->modify('-1 day');$prevFrom=clone $prevTo;$prevFrom->modify('-'.($days-1).' days');
  $pw=array('order_date>=?','order_date<=?');$pp=array($prevFrom->format('Y-m-d'),$prevTo->format('Y-m-d'));
  if(!empty($_GET['seller'])){$pw[]='seller_name=?';$pp[]=$_GET['seller'];}if(!empty($_GET['status'])){$pw[]='status=?';$pp[]=$_GET['status'];}
  $previous=queryAll($pdo,"SELECT COALESCE(SUM(revenue),0) revenue FROM sales_orders WHERE ".implode(' AND ',$pw),$pp)[0];$summary['previous_revenue']=(float)$previous['revenue'];
  if($summary['previous_revenue']>0)$summary['growth']=((float)$summary['revenue']-$summary['previous_revenue'])/$summary['previous_revenue']*100;
 }
}
$ranking=queryAll($pdo,"SELECT seller_name seller,SUM(revenue) revenue,COUNT(*) orders,COUNT(DISTINCT customer_document) clients,SUM(items) items,SUM(revenue)/NULLIF(COUNT(*),0) ticket".$base." GROUP BY seller_name ORDER BY revenue DESC",$params);
$daily=queryAll($pdo,"SELECT order_date date,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY order_date ORDER BY order_date",$params);
$monthly=queryAll($pdo,"SELECT DATE_FORMAT(order_date,'%Y-%m') month,SUM(revenue) revenue,COUNT(*) orders,COUNT(DISTINCT customer_document) clients".$base." GROUP BY DATE_FORMAT(order_date,'%Y-%m') ORDER BY month",$params);
$status=queryAll($pdo,"SELECT status label,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY status ORDER BY revenue DESC",$params);
$products=queryAll($pdo,"SELECT product_code code,MAX(product_description) name,SUM(item_total) revenue,SUM(quantity) quantity".$itemsBase." GROUP BY product_code ORDER BY revenue DESC LIMIT 10",$params);
$customers=queryAll($pdo,"SELECT customer_document document,MAX(customer_name) name,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY customer_document ORDER BY revenue DESC LIMIT 10",$params);
$suppliers=queryAll($pdo,"SELECT supplier_name name,SUM(item_total) revenue,SUM(quantity) quantity".$itemsBase." GROUP BY supplier_name ORDER BY revenue DESC LIMIT 8",$params);
$routes=queryAll($pdo,"SELECT CASE WHEN route='' THEN 'SEM ROTA' ELSE route END label,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY route ORDER BY revenue DESC LIMIT 8",$params);
$branches=queryAll($pdo,"SELECT branch_code label,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY branch_code ORDER BY revenue DESC",$params);
$sellerTypes=queryAll($pdo,"SELECT CASE WHEN seller_type='' THEN 'NÃO INFORMADO' ELSE seller_type END label,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY seller_type ORDER BY revenue DESC",$params);
$weekdays=queryAll($pdo,"SELECT DAYOFWEEK(order_date) weekday,SUM(revenue) revenue,COUNT(*) orders".$base." GROUP BY DAYOFWEEK(order_date) ORDER BY weekday",$params);
$buckets=queryAll($pdo,"SELECT CASE WHEN revenue<1000 THEN 'Até R$ 1 mil' WHEN revenue<3000 THEN 'R$ 1 a 3 mil' WHEN revenue<5000 THEN 'R$ 3 a 5 mil' ELSE 'Acima de R$ 5 mil' END label,COUNT(*) orders,SUM(revenue) revenue".$base." GROUP BY label ORDER BY MIN(revenue)",$params);
$topRevenue=0;foreach($customers as $customer)$topRevenue+=(float)$customer['revenue'];$summary['top10_customer_share']=$summary['revenue']>0?$topRevenue/(float)$summary['revenue']*100:0;
$payload=array('summary'=>$summary,'ranking'=>$ranking,'daily'=>$daily,'monthly'=>$monthly,'status'=>$status,'products'=>$products,'customers'=>$customers,'suppliers'=>$suppliers,'routes'=>$routes,'branches'=>$branches,'seller_types'=>$sellerTypes,'weekdays'=>$weekdays,'buckets'=>$buckets);$json=jsonEncode($payload);apiCacheWrite($cacheKey,$json);apiCacheUnlock($cacheLock);rawJsonResponse($json,'MISS');
