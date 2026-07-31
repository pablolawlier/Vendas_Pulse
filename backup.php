<?php
require __DIR__.'/security.php';
if(PHP_SAPI!=='cli')requireRole(array('admin'),false);
$pdo=db();createSecuritySchema($pdo);$dir=__DIR__.DIRECTORY_SEPARATOR.'backups';
if(!is_dir($dir)&&!mkdir($dir,0750,true))exit("Não foi possível criar a pasta de backups.\n");
$c=config();$file='atacado_pulse_'.date('Y-m-d_His').'.sql';$path=$dir.DIRECTORY_SEPARATOR.$file;
$binary=dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'mysql'.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'mysqldump.exe';
if(!is_file($binary))$binary='mysqldump';
$args=array($binary,'--host='.$c['db_host'],'--port='.$c['db_port'],'--user='.$c['db_user'],'--single-transaction','--routines','--events','--default-character-set=utf8mb4','--result-file='.$path,$c['db_name']);
if($c['db_pass']!=='')array_splice($args,4,0,'--password='.$c['db_pass']);
$escaped=array_map(function($x){return '"'.str_replace('"','\"',$x).'"';},$args);$output=array();$code=0;exec(implode(' ',$escaped).' 2>&1',$output,$code);
if($code===0&&is_file($path)){
    $pdo->prepare("INSERT INTO system_backups(file_name,file_size,status,created_at) VALUES(?,?,'completed',NOW())")->execute(array($file,filesize($path)));
    auditLog('backup_created','backup',$file,null,$pdo);
    $files=glob($dir.DIRECTORY_SEPARATOR.'atacado_pulse_*.sql');usort($files,function($a,$b){return filemtime($b)-filemtime($a);});foreach(array_slice($files,14) as $old)@unlink($old);
    echo "Backup criado: $path\n";exit(0);
}
@unlink($path);$error=implode("\n",$output);$pdo->prepare("INSERT INTO system_backups(file_name,file_size,status,error_message,created_at) VALUES(?,0,'failed',?,NOW())")->execute(array($file,$error));auditLog('backup_failed','backup',$file,array('error'=>$error),$pdo);exit("Falha no backup: $error\n");

