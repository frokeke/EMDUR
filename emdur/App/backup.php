<?php
if(PHP_SAPI!=='cli') exit;
umask(0077);
$projectDir=dirname(__DIR__);
$backupDir=$projectDir.'/copias';
set_error_handler(function($n,$s){throw new Exception($s);});
try{
require $projectDir.'/comum.php';
if(!is_dir($backupDir)&&!mkdir($backupDir,0700,true))throw new Exception('Não foi possível criar o diretório de backups');
chdir($backupDir);
$lock=fopen('backup.lock','c');
if(!flock($lock,LOCK_EX|LOCK_NB))throw new Exception('Backup já em execução');
$file='emdur-'.date('Ymd-His').'.sql.gz';
$tmp=$file.'.part';
$gz=gzopen($tmp,'wb6');
$hash=hash_init('sha256');
function gravar($line){
 global $gz,$hash;
 $line.=";\n";
 if(gzwrite($gz,$line)!==strlen($line))throw new Exception('Gravação incompleta');
 hash_update($hash,$line);
}
q('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
q('START TRANSACTION WITH CONSISTENT SNAPSHOT');
gravar('SET NAMES utf8mb4');
gravar('SET FOREIGN_KEY_CHECKS=0');
foreach(['operadores','tentativas','pessoas','itens','movimentos','linhas'] as $t){
 gravar(row("SHOW CREATE TABLE $t")['Create Table']);
 $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
 $rs=q("SELECT * FROM $t");
 foreach($rs as $r){
  $blobs=[];
  foreach($r as $k=>$v){
   if(in_array($k,['arquivo','foto'],true)&&$v!==null){$blobs[$k]=$v;$v='';}
   $vals[$k]=$v===null?'NULL':"X'".bin2hex((string)$v)."'";
   if(is_int($v)||in_array($k,['id','n','ate','ativo','minimo','saldo','pessoa','origem','operador','expira','falhas','mov','item','qtd'],true)&&$v!==null)$vals[$k]=(string)(int)$v;
  }
  gravar("INSERT INTO $t VALUES (".implode(',',$vals).")");unset($vals);
  foreach($blobs as $k=>$v)for($i=0;$i<strlen($v);$i+=131072)
   gravar("UPDATE movimentos SET $k=CONCAT($k,X'".bin2hex(substr($v,$i,131072))."') WHERE id=".(int)$r['id']);
 }
 $rs->closeCursor();$db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);
}
q('COMMIT');
gravar('SET FOREIGN_KEY_CHECKS=1');
gzclose($gz);
$check=hash_init('sha256');$in=gzopen($tmp,'rb');
hash_update_stream($check,$in);gzclose($in);
if(hash_final($check)!==hash_final($hash))throw new Exception('Verificação falhou');
rename($tmp,$file);
file_put_contents("$file.sha256",hash_file('sha256',$file)."  $file\n");
$files=glob('emdur-*.sql.gz');rsort($files);
foreach(array_slice($files,2) as $old)if(filemtime($old)<time()-86400*max(2,(int)$c['dias'])){
 unlink($old);if(is_file("$old.sha256"))unlink("$old.sha256");
}
file_put_contents('sucesso',agora());
if(is_file('erro'))unlink('erro');
if(in_array('--teste',$argv))echo "OK $file\n";
}catch(Throwable $e){
 if(isset($backupDir)&&is_dir($backupDir))file_put_contents($backupDir.'/erro',date('c'));
 fwrite(STDERR,"Falha no backup EMDUR. Confira banco, extensões, permissões e espaço. ".$e->getCode()."\n");exit(1);
}
