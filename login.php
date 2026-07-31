<?php
require __DIR__.'/security.php';startSecureSession();securityHeaders();$error='';
try{createSecuritySchema(db());}catch(Exception $e){header('Location: install.php');exit;}
if(isset($_GET['logout'])){auditLog('logout');$_SESSION=array();session_destroy();header('Location: login.php');exit;}
if(currentUser()){header('Location: index.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $username=strtolower(trim(isset($_POST['username'])?$_POST['username']:''));$password=isset($_POST['password'])?$_POST['password']:'';
    $attempts=isset($_SESSION['login_attempts'])?$_SESSION['login_attempts']:array('count'=>0,'time'=>time());
    if(time()-$attempts['time']>900)$attempts=array('count'=>0,'time'=>time());
    if($attempts['count']>=8){$error='Muitas tentativas. Aguarde 15 minutos.';}
    else{
        $st=db()->prepare("SELECT * FROM app_users WHERE username=? AND active=1 LIMIT 1");$st->execute(array($username));$row=$st->fetch();
        if($row&&password_verify($password,$row['password_hash'])){
            session_regenerate_id(true);$_SESSION['user']=publicUser($row);$_SESSION['csrf']=bin2hex(random_bytes(32));unset($_SESSION['login_attempts']);
            db()->prepare("UPDATE app_users SET last_login_at=NOW() WHERE id=?")->execute(array($row['id']));auditLog('login');
            header('Location: index.php');exit;
        }
        $attempts['count']++;$_SESSION['login_attempts']=$attempts;$error='Usuário ou senha inválidos.';auditLog('login_failed','user',$username);
    }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#10271f"><title>Entrar — Atacado Pulse</title><link rel="stylesheet" href="assets/css/style.css?v=20260723-9"></head><body class="login-page"><main class="login-shell"><section class="login-brand"><span class="logo">AP</span><div><span class="section-tag">SALA DE DECISÃO</span><h1>Inteligência comercial com acesso seguro.</h1><p>Indicadores, oportunidades e metas protegidos por perfil.</p></div><small>Atacado Pulse • Filial 96</small></section><section class="login-card"><div><span class="section-tag">ACESSO RESTRITO</span><h2>Bem-vindo de volta</h2><p>Use seu usuário corporativo para continuar.</p></div><?php if($error):?><div class="notice error"><?=htmlspecialchars($error)?></div><?php endif;?><form method="post" autocomplete="on"><label>Usuário<input name="username" autocomplete="username" required autofocus></label><label>Senha<input name="password" type="password" autocomplete="current-password" required></label><button>Entrar no painel</button></form><small>Se você não possui acesso, solicite ao administrador.</small></section></main></body></html>

