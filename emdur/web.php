<?php
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function p($k){return trim((string)($_POST[$k]??''));}
function exigir($ok,$msg='Dados inválidos.'){if(!$ok)throw new DomainException($msg);}
function ir($url='?'){header("Location: $url",true,303);exit;}
function form($a){global $csrf;echo "<form method=post enctype='multipart/form-data'><input type=hidden name=csrf value='$csrf'><input type=hidden name=a value='$a'>";}
function campo($k,$label,$v='',$type='text',$attr=''){
 echo "<label>$label<input name='$k' type='$type' value='".h($v)."' $attr></label>";
}
function botao($s){echo "<button>$s</button></form>";}
function topo($titulo){
 global $uid;
 echo "<!doctype html><html lang=pt-BR><meta charset=utf-8><meta name=viewport content='width=device-width,initial-scale=1'><title>EMDUR • $titulo</title><link rel=stylesheet href=Assets/Style/estilo.css><script defer src=Assets/Scripts/qrcode.js></script><script defer src=ui.js></script><body><header><strong>EMDUR</strong> &nbsp; Segurança do Trabalho";
 if($uid){echo "<nav>";
 foreach(['inicio'=>'Painel','pessoas'=>'Funcionários','itens'=>'Estoque','novo'=>'Movimentar','historico'=>'Histórico','pendentes'=>'Validações','csv'=>'Exportar CSV','conta'=>'Conta'] as $k=>$v)echo "<a href='?v=$k'>$v</a>";
 form('sair');botao('Sair');echo '</nav>';}
 echo "</header><main><h1>$titulo</h1>";
}
function anexo($k,$foto=false){
 $f=$_FILES[$k]??[];
 exigir(($f['error']??1)===0&&$f['size']<=3000000,'Envie um arquivo de até 3 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 exigir(in_array($mime,['image/png','image/jpeg'])||(!$foto&&$mime==='application/pdf'),'Use JPG, PNG ou PDF (somente imagem para selfie).');
 return [file_get_contents($f['tmp_name']),$mime];
}
function linhas($id){return q('SELECT * FROM linhas WHERE mov=? ORDER BY item',$id)->fetchAll();}
function baixa($m,$file,$mime,$foto=null,$assinatura=false){
 global $ip;
 $id=$m['id'];
 foreach(linhas($id) as $l){
 exigir(q('UPDATE itens SET saldo=saldo-? WHERE id=? AND saldo>=?',$l['qtd'],$l['item'],$l['qtd'])->rowCount(),'Saldo insuficiente. Verifique o estoque.');
 }
 $reg=json_encode(['ip'=>$ip,'via'=>$assinatura?'PIN e assinatura':'comprovante','sha256'=>hash('sha256',$file),'foto'=>$foto?hash('sha256',$foto):null,'itens'=>linhas($id)],JSON_UNESCAPED_UNICODE);
 q("UPDATE movimentos SET estado='Confirmado',arquivo=?,mime=?,foto=?,validado=?,token=NULL,registro=? WHERE id=?",$file,$mime,$foto,agora(),$reg,$id);
}
function saldoEntrega($id,$item){
 return (int)row("SELECT l.qtd-COALESCE((SELECT SUM(d.qtd) FROM linhas d JOIN movimentos m ON m.id=d.mov WHERE m.origem=l.mov AND d.item=l.item),0) restante FROM linhas l WHERE mov=? AND item=?",$id,$item)['restante'];
}
function lista($where='1',$args=[]){
 echo '<table><tr><th>Data<th>Operação<th>Funcionário<th>Situação<th>Detalhes';
 foreach(q("SELECT m.id,m.data,m.tipo,m.estado,p.nome FROM movimentos m LEFT JOIN pessoas p ON p.id=m.pessoa WHERE $where ORDER BY m.id DESC",...$args) as $r)
 echo '<tr><td>'.h($r['data']).'<td>'.h($r['tipo']).'<td>'.h($r['nome']).'<td>'.h($r['estado'])."<td><a href='?v=doc&id={$r['id']}'>Abrir #{$r['id']}</a>";
 echo '</table>';
}
$uid=0;
try{
require __DIR__.'/comum.php';
$id=(int)($_GET['id']??0);$v=$_GET['v']??'inicio';$a=p('a');
$ip=$_SERVER['REMOTE_ADDR'];
$token=(string)($_GET['assinar']??'');
if($_SERVER['REQUEST_METHOD']==='POST')exigir(hash_equals($csrf,p('csrf')),'Sessão expirada. Reabra a página.');
if($token!==''){
 $db->beginTransaction();
 $m=row("SELECT id,pessoa,nota FROM movimentos WHERE token=? AND expira>? AND falhas<5 AND estado='Pendente' FOR UPDATE",hash('sha256',$token),time());
 exigir($m,'Link vencido, usado ou bloqueado.');
 $e=row('SELECT * FROM pessoas WHERE id=? FOR UPDATE',$m['pessoa']);
 exigir($e['ativo'],'Cadastro inativo.');
 if($a==='assinar'){
 $pin=p('pin');
 exigir(preg_match($e['sal']?'/^[0-9]{4,8}$/D':'/^[0-9]{6,10}$/D',$pin),'Use de 6 a 10 números.');
 if($e['pin']){
 $ok=$e['sal']?hash_equals($e['pin'],hash_pbkdf2('sha256',$pin,hex2bin($e['sal']),600000)):password_verify($pin,$e['pin']);
 if(!$ok){q('UPDATE movimentos SET falhas=falhas+1 WHERE id=?',$m['id']);$db->commit();throw new DomainException('PIN incorreto.');}
 }else{
 exigir($pin===p('repetir'),'Os PINs devem ser iguais.');
 q('UPDATE pessoas SET pin=? WHERE id=?',password_hash($pin,PASSWORD_DEFAULT),$e['id']);
 }
 $sig=base64_decode(substr(p('desenho'),22),true);
 exigir(p('aceito')&&$sig&&strlen($sig)<500000&&(@getimagesizefromstring($sig)[2]??0)===IMAGETYPE_PNG,'Confira a assinatura e o aceite.');
 [$foto]=anexo('foto',true);
 baixa($m,$sig,'image/png',$foto,true);$db->commit();topo('Recebimento confirmado');exit('Cautela nº '.$m['id'].'. Solicite sua via ao responsável.');
 }
 $db->commit();topo('Cautela #'.$m['id']);echo h($e['nome']).' • '.h($m['nota']);
 foreach(linhas($m['id']) as $l)echo '<p>'.$l['qtd'].' × '.h($l['descricao']).'</p>';
 echo '<p>A assinatura, a selfie e o IP ficarão registrados junto à cautela para comprovar o recebimento.</p>';
 form('assinar');campo('pin',$e['pin']?'PIN':'Crie seu PIN de 6 a 10 números','','password','required inputmode=numeric');
 if(!$e['pin'])campo('repetir','Repita o PIN','','password','required');
 echo '<label>Selfie até 3 MB<input type=file name=foto accept="image/jpeg,image/png" capture=user required></label><canvas width=600 height=200></canvas><button type=button id=limpar>Limpar assinatura</button><input type=hidden name=desenho><label><input type=checkbox name=aceito value=1 required>Recebi os itens acima e assumo a responsabilidade pelo uso adequado, guarda e conservação.</label>';
 botao('Assinar e confirmar');exit;
}
$uid=$_SESSION['uid']??0;
if(!$uid){
 $primeiro=!row('SELECT id FROM operadores LIMIT 1');
 if($a==='login'){
 q('INSERT INTO tentativas VALUES (?,1,?) ON DUPLICATE KEY UPDATE n=IF(ate<?,1,n+1),ate=IF(ate<?,VALUES(ate),ate)',$ip,time()+900,time(),time());
 exigir(row('SELECT n FROM tentativas WHERE ip=?',$ip)['n']<=8,'Aguarde 15 minutos.');
 if($primeiro){
 exigir(strlen($c['ativacao']??'')>=32&&!str_starts_with($c['ativacao'],'TROQUE')&&hash_equals($c['ativacao'],p('chave')),'Confira a chave de ativação.');
 exigir(p('login')&&strlen(p('senha'))>=12&&strlen(p('senha'))<=72,'Informe login e senha de 12 a 72 bytes.');
 q('INSERT INTO operadores VALUES (1,?,?)',p('login'),password_hash(p('senha'),PASSWORD_DEFAULT));
 }
 $u=row('SELECT * FROM operadores WHERE login=?',p('login'));
 exigir($u&&password_verify(p('senha'),$u['senha']),'Login ou senha inválidos.');
 q('DELETE FROM tentativas WHERE ip=?',$ip);session_regenerate_id(true);$_SESSION=['uid'=>$u['id'],'hora'=>time()];ir();
 }
 topo($primeiro?'Cadastrar administrador':'Acesso ao estoque');form('login');
 if($primeiro)campo('chave','Chave de ativação','','password','required');
 campo('login','Usuário','','text','required');campo('senha',$primeiro?'Senha de pelo menos 12 caracteres':'Senha','','password','required');botao('Entrar');exit;
}
$campos=['pessoas'=>['nome'=>'Nome','matricula'=>'Matrícula','setor'=>'Setor','cargo'=>'Função','calcado'=>'Calçado','calca'=>'Calça','camisa'=>'Camisa','admissao'=>'Admissão','desligamento'=>'Desligamento','ativo'=>'Ativo (1 ou 0)'],'itens'=>['nome'=>'Descrição','codigo'=>'Código','categoria'=>'Categoria','unidade'=>'Unidade','minimo'=>'Estoque mínimo','marca'=>'Marca','ca'=>'CA','tamanho'=>'Tamanho','lote'=>'Lote']];
if($a){
 if($a==='sair'){session_destroy();ir();}
 $db->beginTransaction();$dest='?';
 if(isset($campos[$a])){
 $keys=array_keys($campos[$a]);$values=array_map('p',$keys);
 exigir($values[0]!==''&&$values[1]!==''&&($a==='itens'?ctype_digit(p('minimo')):in_array(p('ativo'),['0','1'],true)));
 $set=implode('=?,',$keys).'=?';
 if($id){$values[]=$id;q("UPDATE $a SET $set WHERE id=?",...$values);}
 else q("INSERT INTO $a SET $set",...$values);
 $dest="?v=$a";
 }elseif($a==='senha'||$a==='pin'){
 exigir(password_verify(p('atual'),row('SELECT senha FROM operadores WHERE id=?',$uid)['senha']),'Senha inválida.');
 if($a==='pin'){q("UPDATE pessoas SET pin='',sal='' WHERE id=?",$id);q('UPDATE movimentos SET token=NULL WHERE pessoa=?',$id);}
 else{exigir(strlen(p('nova'))>=12&&strlen(p('nova'))<=72);q('UPDATE operadores SET senha=? WHERE id=?',password_hash(p('nova'),PASSWORD_DEFAULT),$uid);}
 }elseif(in_array($a,['Entrada','Entrega','Devolução'])){
 $pessoa=null;$origem=null;$nota=p('nota');
 if(!$origem&&$a!=='Devolução')exigir(p('fim'),'Formulário incompleto. Ative o JavaScript ou confira os limites do PHP.');
 if($a==='Entrega'){
 $pessoa=(int)p('pessoa');exigir(row('SELECT id FROM pessoas WHERE ativo=1 AND id=? FOR UPDATE',$pessoa),'Selecione um funcionário ativo.');
 }
 if($a==='Devolução'){
 $origem=$id;$o=row("SELECT pessoa FROM movimentos WHERE id=? AND tipo='Entrega' AND estado='Confirmado' FOR UPDATE",$id);exigir($o&&$nota,'Informe o motivo.');$pessoa=$o['pessoa'];
 }
 q('INSERT INTO movimentos(tipo,estado,pessoa,origem,data,operador,nota) VALUES(?,?,?,?,?,?,?)',$a,$a==='Entrega'?'Pendente':'Confirmado',$pessoa,$origem,agora(),$uid,$nota);
 $mid=(int)$db->lastInsertId();$n=0;
 foreach($_POST['qtd']??[] as $key=>$val){
 if($val===''||$val==='0')continue;
 exigir(ctype_digit($val)&&$val>0&&$val<=1000000);
 $i=row('SELECT * FROM itens WHERE id=? FOR UPDATE',$key);exigir($i);
 if($origem)exigir($val<=saldoEntrega($origem,$key),'Quantidade superior ao saldo entregue.');
 if($a==='Entrega')exigir($val<=$i['saldo'],'Quantidade indisponível.');
 else q('UPDATE itens SET saldo=saldo+? WHERE id=?',$val,$key);
 $desc="{$i['codigo']} · {$i['nome']} ({$i['unidade']}) · {$i['marca']} · CA {$i['ca']} · Tam. {$i['tamanho']} · Lote {$i['lote']}";
 q('INSERT INTO linhas VALUES (?,?,?,?)',$mid,$key,$val,$desc);$n++;
 }
 exigir($n<=50,'Selecione até 50 itens.');exigir($n,'Preencha pelo menos uma quantidade.');$dest="?v=doc&id=$mid";
 }else{
 $m=row("SELECT id FROM movimentos WHERE id=? AND estado='Pendente' FOR UPDATE",$id);exigir($m,'Cautela indisponível.');
 if($a==='cancelar')q("UPDATE movimentos SET estado='Cancelado',token=NULL WHERE id=?",$id);
 elseif($a==='gerar'){
 $t=bin2hex(random_bytes(32));q('UPDATE movimentos SET token=?,expira=?,falhas=0 WHERE id=?',hash('sha256',$t),time()+600,$id);$_SESSION['link'][$id]=$t;
 }elseif($a==='confirmar'){[$file,$mime]=anexo('arquivo');baixa($m,$file,$mime);}
 else exigir(false);
 $dest="?v=doc&id=$id";
 }
 $db->commit();ir($dest);
}
if($v==='arquivo'||$v==='foto'){
 $r=row("SELECT $v AS dados,mime FROM movimentos WHERE id=?",$id);exigir($r&&!empty($r['dados']));
 $mime=$v==='foto'?(new finfo(FILEINFO_MIME_TYPE))->buffer($r['dados']):$r['mime'];
 header("Content-Type: $mime");header('Content-Disposition: '.($mime==='application/pdf'?'attachment':'inline')."; filename=$v-$id.".explode('/',$mime)[1]);exit($r['dados']);
}
if($v==='csv'){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=fichas.csv');
 $f=fopen('php://output','w');echo "\xEF\xBB\xBF";
 fputcsv($f,['Nome','Matrícula','Setor','Movimento','Origem','Data','Tipo','Estado','Item','Quantidade','Observação'],';','"','');
 foreach(q("SELECT p.nome,p.matricula,p.setor,m.id,m.origem,m.data,m.tipo,m.estado,l.descricao,l.qtd,m.nota FROM pessoas p LEFT JOIN movimentos m ON m.pessoa=p.id LEFT JOIN linhas l ON l.mov=m.id ORDER BY p.nome,m.id") as $r)
 fputcsv($f,array_map(fn($s)=>preg_match('/^[\s]*[=+@-]/u',(string)$s)?"'".$s:$s,$r),';','"','');
 exit;
}
if(isset($campos[$v])){
 $emp=$v==='pessoas';$r=$id?row("SELECT * FROM $v WHERE id=?",$id):['ativo'=>1,'minimo'=>0];
 exigir($r);topo($emp?'Funcionários':'Estoque');
 echo '<details '.($id?'open':'').'><summary>'.($id?'Editar cadastro':'+ Novo cadastro').'</summary>';form($v);
 $j=0;foreach($campos[$v] as $k=>$label)campo($k,$label,$r[$k]??'','text',$j++<2?'required':'');
 botao('Salvar');echo '</details>';
 if($id&&$emp){
 echo '<h2>'.h($r['nome']).'</h2><p>'.h($r['matricula'].' • '.$r['setor'].' • '.$r['cargo']).'</p><button class=print>Imprimir ficha / PDF</button>';
 echo '<h3>Em posse</h3>';
 foreach(q("SELECT l.* FROM linhas l JOIN movimentos m ON m.id=l.mov WHERE m.tipo='Entrega' AND m.estado='Confirmado' AND m.pessoa=?",$id) as $l)
 if($rem=saldoEntrega($l['mov'],$l['item']))echo '<p>'.$rem.' × '.h($l['descricao']).'</p>';
 lista('m.pessoa=?',[$id]);echo '<details><summary>Redefinir PIN e invalidar links</summary>';form('pin');campo('atual','Senha do administrador','','password','required');botao('Apagar PIN');echo '</details>';exit;
 }
 echo '<input id=busca placeholder="Pesquisar nesta lista"><table><tr><th>Nome<th>'.($emp?'Matrícula<th>Setor<th>Situação':'Código<th>Marca / CA / Tam. / Lote<th>Saldo / Mínimo').'<th>Ação';
 foreach(q("SELECT * FROM $v ORDER BY nome") as $x){
 echo '<tr><td>'.h($x['nome']).'<td>';
 if($emp)echo h($x['matricula']).'<td>'.h($x['setor']).'<td>'.($x['ativo']?'Ativo':'Inativo');
 else echo h($x['codigo']).'<td>'.h(implode(' / ',[$x['marca'],$x['ca'],$x['tamanho'],$x['lote']])).'<td class="'.($x['saldo']<=$x['minimo']?'alerta':'').'">'.$x['saldo'].' / '.$x['minimo'].' '.h($x['unidade']);
 echo "<td><a href='?v=$v&id={$x['id']}'>".($emp?'Ficha':'Editar').'</a>';
 }
 echo '</table>';
}elseif($v==='novo'){
 $ent=isset($_GET['entrega']);topo($ent?'Nova entrega':'Entrada no estoque');
 echo '<a href="?v=novo">Entrada</a> &nbsp; <a href="?v=novo&entrega=1">Entrega a funcionário</a>';
 form($ent?'Entrega':'Entrada');
 if($ent){
 echo '<label>Funcionário<select name=pessoa required><option value="">Selecione</option>';
 foreach(q('SELECT * FROM pessoas WHERE ativo=1 ORDER BY nome') as $r)echo "<option value='{$r['id']}'>".h($r['nome'].' • '.$r['matricula']).'</option>';
 echo '</select></label>';
 }
 campo('nota','Observação');echo '<input id=busca placeholder="Buscar item"><table><tr><th>Material<th>Saldo<th>Quantidade';
 foreach(q('SELECT * FROM itens ORDER BY nome') as $r)echo '<tr><td>'.h(implode(' · ',[$r['codigo'],$r['nome'],$r['marca'],$r['tamanho'],$r['lote']]))."<td>{$r['saldo']}<td><input type=number min=0 data-item='{$r['id']}' name='qtd[{$r['id']}]'>";
 echo '</table><input type=hidden name=fim value=1>';botao($ent?'Emitir cautela':'Registrar entrada');
}elseif($v==='doc'){
 $m=row('SELECT m.*,p.nome,p.matricula,p.setor,o.login FROM movimentos m LEFT JOIN pessoas p ON p.id=m.pessoa JOIN operadores o ON m.operador=o.id WHERE m.id=?',$id);
 exigir($m);$ent=$m['tipo']==='Entrega';topo(($ent?'Termo de cautela':$m['tipo'])." #$id");
 echo '<p>'.h($m['data'].' • '.$m['estado'].' • Operador '.$m['login']).'</p>';
 if($m['pessoa'])echo "<a href='?v=pessoas&id={$m['pessoa']}'>".h($m['nome'].' • '.$m['matricula'].' • '.$m['setor']).'</a>';
 if($m['origem'])echo " • <a href='?v=doc&id={$m['origem']}'>Cautela #{$m['origem']}</a>";
 echo '<p>'.h($m['nota']).'</p><table><tr><th>Descrição<th>Quantidade';
 foreach(linhas($id) as $l)echo '<tr><td>'.h($l['descricao']).'<td>'.$l['qtd'];
 echo '</table>';
 if($ent){
 echo '<p>Recebi os itens acima e assumo a responsabilidade pelo uso adequado, guarda e conservação.</p>';
 if($m['foto'])echo "<img width=250 src='?v=arquivo&id=$id' alt=Assinatura>";
 else echo '<p style="margin-top:4em">___________________________________<br>Assinatura do funcionário</p>';
 if($m['arquivo'])echo 'Validado em '.h($m['validado'])." • <a href='?v=arquivo&id=$id'>Comprovante</a>";
 if($m['foto'])echo " • <a class=noprint href='?v=foto&id=$id'>Selfie</a>";
 }
 echo '<p><button class=print>Imprimir / Salvar PDF</button></p><section class=noprint>';
 if($m['estado']==='Pendente'){
 form('confirmar');campo('arquivo','Comprovante assinado • PDF, JPG ou PNG até 3 MB','','file','required');botao('Anexar e confirmar entrega');
 form('gerar');botao('Gerar QR para assinatura • 10 minutos');
 $t=$_SESSION['link'][$id]??'';
 if($t&&$m['expira']>time()&&hash('sha256',$t)===$m['token'])echo '<a id=qr href="'.h(rtrim($c['url'],'/').'/?assinar='.$t).'">Abrir assinatura</a>';
 echo '<details><summary>Cancelar esta cautela</summary>';form('cancelar');botao('Confirmar cancelamento');echo '</details>';
 }elseif($ent&&$m['estado']==='Confirmado'){
 echo '<h2>Devolver ao estoque</h2>';form('Devolução');
 foreach(linhas($id) as $l)if($n=saldoEntrega($id,$l['item']))campo("qtd[{$l['item']}]",h($l['descricao'])." • Em posse $n",'','number',"min=0 max=$n");
 campo('nota','Motivo da devolução','','text','required');botao('Registrar devolução');
 }
}elseif($v==='conta'){
 topo('Alterar senha');form('senha');campo('atual','Senha atual','','password','required');campo('nova','Nova senha','','password','required minlength=12');botao('Salvar senha');
}elseif(in_array($v,['historico','pendentes'])){
 topo($v==='historico'?'Histórico':'Aguardando validação');echo '<input id=busca placeholder="Pesquisar nesta lista">';lista($v==='historico'?'1':"m.estado='Pendente'");
}else{
 topo('Controle de materiais');
 echo '<div class=grid>';
 foreach(['Funcionários ativos'=>['pessoas','pessoas WHERE ativo=1'],'Itens no mínimo ou abaixo'=>['itens','itens WHERE saldo<=minimo'],'Cautelas pendentes'=>['pendentes',"movimentos WHERE estado='Pendente'"]] as $label=>[$url,$table])
 echo "<a href='?v=$url'><b>".row("SELECT COUNT(*) n FROM $table")['n']."</b>$label</a>";
 echo '</div>';
 $s=__DIR__.'/copias/sucesso';
 $ok=is_file($s)&&filemtime($s)>time()-93600&&!is_file(__DIR__.'/copias/erro')&&glob(__DIR__.'/copias/emdur-*.sql.gz');
 echo '<p class="'.($ok?'':'alerta').'">'.($ok?'Backup verificado':'Atenção • confira o agendamento e os backups').' • Último sucesso '.(is_file($s)?h(file_get_contents($s)):'ainda não registrado').'</p>';
 echo '<a href="?v=novo&entrega=1">+ Emitir cautela</a><h2>Movimentações</h2>';lista();
}
}catch(Throwable $e){
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 if(!headers_sent()){http_response_code(400);topo('Verifique a operação');}
 if(!$e instanceof DomainException)error_log('EMDUR '.get_class($e).' '.$e->getCode().' linha '.$e->getLine());
 echo '<p>'.h($e instanceof DomainException?$e->getMessage():($e->getCode()==='23000'?'Cadastro duplicado ou vínculo inválido.':'Não foi possível concluir. Confira configuração, dados e log do servidor.')).'</p><a href="?">Voltar ao início</a>';
}
