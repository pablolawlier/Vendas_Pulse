<?php
require_once __DIR__.'/database.php';

function startSecureSession(){
    if(session_status()===PHP_SESSION_ACTIVE)return;
    $secure=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';
    session_name('atacado_pulse_session');
    session_set_cookie_params(array('lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax'));
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_start();
}
function securityHeaders(){
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}
function createSecuritySchema($pdo){
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(60) NOT NULL,
        display_name VARCHAR(120) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin','manager','supervisor','seller') NOT NULL DEFAULT 'seller',
        seller_name VARCHAR(120) NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        last_login_at DATETIME NULL,
        password_changed_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uq_app_user_username(username),
        KEY idx_app_user_role(role),
        KEY idx_app_user_seller(seller_name)
    ) ENGINE=InnoDB");
    $roleColumn=$pdo->query("SHOW COLUMNS FROM app_users LIKE 'role'")->fetch();
    if($roleColumn&&strpos($roleColumn['Type'],'supervisor')===false)$pdo->exec("ALTER TABLE app_users MODIFY role ENUM('admin','manager','supervisor','seller') NOT NULL DEFAULT 'seller'");    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        username VARCHAR(60) NULL,
        action VARCHAR(80) NOT NULL,
        entity_type VARCHAR(60) NULL,
        entity_id VARCHAR(160) NULL,
        details TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        KEY idx_audit_created(created_at),
        KEY idx_audit_user(user_id,created_at),
        KEY idx_audit_action(action,created_at)
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_backups (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        file_name VARCHAR(255) NOT NULL,
        file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
        status ENUM('completed','failed') NOT NULL,
        error_message TEXT NULL,
        created_at DATETIME NOT NULL,
        KEY idx_backup_created(created_at)
    ) ENGINE=InnoDB");
}
function currentUser(){if(PHP_SAPI==='cli')return null;startSecureSession();return isset($_SESSION['user'])?$_SESSION['user']:null;}
function wantsJson(){return basename(isset($_SERVER['SCRIPT_NAME'])?$_SERVER['SCRIPT_NAME']:'')==='api.php'||basename(isset($_SERVER['SCRIPT_NAME'])?$_SERVER['SCRIPT_NAME']:'')==='import.php';}
function requireLogin($json=null){
    startSecureSession(); securityHeaders();
    if(isset($_SESSION['user'])){
        $account=db()->prepare("SELECT * FROM app_users WHERE id=? AND active=1 LIMIT 1");$account->execute(array($_SESSION['user']['id']));$accountRow=$account->fetch();
        if(!$accountRow){$_SESSION=array();session_destroy();if($json===null)$json=wantsJson();if($json)jsonResponse(array('error'=>'Este acesso não está mais disponível.','auth_required'=>true),401);header('Location: login.php');exit;}
        $_SESSION['user']=publicUser($accountRow);
        $script=basename(isset($_SERVER['SCRIPT_NAME'])?$_SERVER['SCRIPT_NAME']:'');
        if(!empty($_SESSION['user']['must_change_password'])&&!in_array($script,array('account.php','login.php'),true)){
            if($json===null)$json=wantsJson();
            if($json)jsonResponse(array('error'=>'Troque sua senha temporária para continuar.','password_change_required'=>true),403);
            header('Location: account.php?first=1');exit;
        }
        return $_SESSION['user'];
    }
    if($json===null)$json=wantsJson();
    if($json)jsonResponse(array('error'=>'Sessão expirada. Entre novamente.','auth_required'=>true),401);
    $return=isset($_SERVER['REQUEST_URI'])?$_SERVER['REQUEST_URI']:'index.php';
    header('Location: login.php?return='.rawurlencode($return));exit;
}
function requireRole($roles,$json=null){
    $user=requireLogin($json);$roles=(array)$roles;
    if(in_array($user['role'],$roles,true))return $user;
    if($json===null)$json=wantsJson();
    auditLog('access_denied',null,null,array('required'=>$roles));
    if($json)jsonResponse(array('error'=>'Você não tem permissão para esta ação.'),403);
    http_response_code(403);exit('Acesso não autorizado.');
}
function csrfToken(){startSecureSession();if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verifyCsrf(){
    startSecureSession();$token=isset($_SERVER['HTTP_X_CSRF_TOKEN'])?$_SERVER['HTTP_X_CSRF_TOKEN']:(isset($_POST['csrf'])?$_POST['csrf']:'');
    if(!$token||empty($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$token))jsonResponse(array('error'=>'A sessão de segurança expirou. Atualize a página e tente novamente.'),419);
}
function auditLog($action,$entityType=null,$entityId=null,$details=null,$pdo=null){
    try{
        if(!$pdo)$pdo=db();createSecuritySchema($pdo);$user=currentUser();
        $st=$pdo->prepare("INSERT INTO audit_logs(user_id,username,action,entity_type,entity_id,details,ip_address,user_agent,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())");
        $st->execute(array($user?$user['id']:null,$user?$user['username']:null,$action,$entityType,$entityId,$details===null?null:json_encode($details,JSON_UNESCAPED_UNICODE),isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:null,substr(isset($_SERVER['HTTP_USER_AGENT'])?$_SERVER['HTTP_USER_AGENT']:'CLI',0,255)));
    }catch(Exception $ignored){}
}
function effectiveSeller($requested=''){
    $user=requireLogin(true);
    return $user['role']==='seller'?$user['seller_name']:trim((string)$requested);
}
function publicUser($row){return array('id'=>(int)$row['id'],'username'=>$row['username'],'display_name'=>$row['display_name'],'role'=>$row['role'],'seller_name'=>$row['seller_name'],'must_change_password'=>empty($row['password_changed_at']));}
