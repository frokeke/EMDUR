<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){http_response_code(403);exit('Abra o endereço com HTTPS.');}
ini_set('session.use_strict_mode','1');
session_name('EMDURSESSID');
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if(time()-($_SESSION['hora']??time())>1800)$_SESSION=[];
$_SESSION['hora']=time();
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(24));
$priv=dirname(__DIR__,2).'/emdur';
require "$priv/App/bootstrap.php";
