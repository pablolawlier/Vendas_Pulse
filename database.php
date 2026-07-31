<?php
function config() {
    static $c;
    if (!$c) {
        $path = __DIR__.'/config.php';
        if (!is_file($path)) {
            throw new Exception('Configuracao ausente. Copie config.example.php para config.php e informe os dados locais do banco.');
        }
        $c = require $path;
    }
    return $c;
}
function db($withDatabase = true) {
    static $connections = array(); $key = $withDatabase ? 'db' : 'server';
    if (isset($connections[$key])) return $connections[$key];
    $c=config(); $dsn='mysql:host='.$c['db_host'].';port='.$c['db_port'].($withDatabase?';dbname='.$c['db_name']:'').';charset=utf8mb4';
    try { $connections[$key]=new PDO($dsn,$c['db_user'],$c['db_pass'],array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false)); }
    catch(PDOException $e){ throw new Exception('Falha na conexão com MySQL: '.$e->getMessage()); }
    return $connections[$key];
}
function jsonEncode($data){ return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_NUMERIC_CHECK); }
function jsonResponse($data,$status=200,$cacheStatus=null){
    if($status===200&&!empty($data['success'])&&isset($data['inserted'])&&basename(isset($_SERVER['SCRIPT_FILENAME'])?$_SERVER['SCRIPT_FILENAME']:'')==='import.php'){
        try{refreshSalesOrders(db());}catch(Exception $ignored){}
    }
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    header($status===200?'Cache-Control: private, max-age=30':'Cache-Control: no-store');
    if($cacheStatus) header('X-Dashboard-Cache: '.$cacheStatus);
    echo jsonEncode($data); exit;
}
function rawJsonResponse($json,$cacheStatus='HIT'){
    http_response_code(200); header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, max-age=30'); header('X-Dashboard-Cache: '.$cacheStatus);
    echo $json; exit;
}
function datasetVersion($pdo){
    $row=$pdo->query("SELECT COALESCE(MAX(id),0) last_id,COALESCE(SUM(rows_inserted),0) rows_total,COALESCE(MAX(UNIX_TIMESTAMP(finished_at)),0) finished FROM imports WHERE status='completed'")->fetch();
    return $row['last_id'].'-'.$row['rows_total'].'-'.$row['finished'];
}
function apiCacheDirectory(){
    $dir=rtrim(sys_get_temp_dir(),'\\/').DIRECTORY_SEPARATOR.'vendas_dashboard_cache';
    if(!is_dir($dir)) @mkdir($dir,0775,true);
    return $dir;
}
function apiCacheKey($action,$params,$version){
    unset($params['action'],$params['_'],$params['refresh']); ksort($params);
    return hash('sha256',$action.'|'.$version.'|'.json_encode($params));
}
function apiCachePath($key){ return apiCacheDirectory().DIRECTORY_SEPARATOR.$key.'.json'; }
function apiCacheRead($key){
    $path=apiCachePath($key); if(!is_file($path)) return false;
    $json=@file_get_contents($path); return $json!==false&&$json!==''?$json:false;
}
function apiCacheLock($key){
    $handle=@fopen(apiCacheDirectory().DIRECTORY_SEPARATOR.$key.'.lock','c');
    if($handle) flock($handle,LOCK_EX); return $handle;
}
function apiCacheUnlock($handle){ if($handle){flock($handle,LOCK_UN);fclose($handle);} }
function apiCacheWrite($key,$json){
    $path=apiCachePath($key); $tmp=$path.'.'.getmypid().'.tmp';
    if(@file_put_contents($tmp,$json,LOCK_EX)!==false) @rename($tmp,$path); else @unlink($tmp);
}
function createSalesOrdersSchema($pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS analytics_state (state_key VARCHAR(40) PRIMARY KEY,state_value VARCHAR(160) NOT NULL,updated_at DATETIME NOT NULL) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sales_orders (order_number VARCHAR(30) PRIMARY KEY,order_date DATE NOT NULL,customer_document VARCHAR(30),customer_name VARCHAR(160),seller_name VARCHAR(120) NOT NULL,seller_type VARCHAR(30),status VARCHAR(30),branch_code VARCHAR(20),route VARCHAR(80),revenue DECIMAL(18,2) NOT NULL DEFAULT 0,items DECIMAL(18,3) NOT NULL DEFAULT 0,line_count INT UNSIGNED NOT NULL DEFAULT 0,KEY idx_so_date(order_date),KEY idx_so_seller_date(seller_name,order_date),KEY idx_so_date_status(order_date,status),KEY idx_so_customer(customer_document)) ENGINE=InnoDB");
}
function createOrderStatusHistorySchema($pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_status_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_number VARCHAR(30) NOT NULL,status VARCHAR(30) NOT NULL,observed_at DATETIME NOT NULL,UNIQUE KEY uq_order_status(order_number,status),KEY idx_osh_status_date(status,observed_at),KEY idx_osh_order_date(order_number,observed_at)) ENGINE=InnoDB");
}
function createSalesGoalsSchema($pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS sales_goals (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,goal_month DATE NOT NULL,scope ENUM('company','branch','seller') NOT NULL,scope_key VARCHAR(120) NOT NULL,target_amount DECIMAL(18,2) NOT NULL DEFAULT 0,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,UNIQUE KEY uq_goal_scope(goal_month,scope,scope_key),KEY idx_goal_month(goal_month)) ENGINE=InnoDB");
}
function captureOrderStatusHistory($pdo){
    createOrderStatusHistorySchema($pdo);
    $pdo->exec("INSERT IGNORE INTO order_status_history(order_number,status,observed_at) SELECT order_number,UPPER(status),NOW() FROM sales_orders WHERE status IS NOT NULL AND status<>''");
}
function refreshSalesOrders($pdo){
    $locked=(int)$pdo->query("SELECT GET_LOCK('vendas_dashboard_orders',120)")->fetchColumn();
    if(!$locked) throw new Exception('Não foi possível atualizar o resumo de pedidos.');
    try{
        createSalesOrdersSchema($pdo); $version=datasetVersion($pdo);
        $check=$pdo->query("SELECT state_value FROM analytics_state WHERE state_key='sales_orders'");
        if($check->fetchColumn()===$version)return;
        $pdo->exec('TRUNCATE TABLE sales_orders');
        $pdo->exec("INSERT INTO sales_orders(order_number,order_date,customer_document,customer_name,seller_name,seller_type,status,branch_code,route,revenue,items,line_count) SELECT order_number,MIN(order_date),MAX(customer_document),MAX(customer_name),MAX(seller_name),MAX(seller_type),MAX(status),MAX(branch_code),MAX(route),SUM(item_total),SUM(quantity),COUNT(*) FROM sales_items GROUP BY order_number");
        captureOrderStatusHistory($pdo);
        $save=$pdo->prepare("INSERT INTO analytics_state(state_key,state_value,updated_at) VALUES('sales_orders',?,NOW()) ON DUPLICATE KEY UPDATE state_value=VALUES(state_value),updated_at=NOW()");$save->execute(array($version));
    }finally{$pdo->query("SELECT RELEASE_LOCK('vendas_dashboard_orders')");}
}
function ensureSalesOrders($pdo){
    createSalesOrdersSchema($pdo); $version=datasetVersion($pdo);
    $check=$pdo->query("SELECT state_value FROM analytics_state WHERE state_key='sales_orders'");
    if($check->fetchColumn()!==$version)refreshSalesOrders($pdo);
}
function ensureInstalled(){ try{$pdo=db();$pdo->query('SELECT 1 FROM sales_items LIMIT 1');}catch(Exception $e){jsonResponse(array('error'=>'Banco ainda não instalado. Acesse install.php primeiro.','setup'=>true),503);} }
