<?php
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function p($k){return trim((string)($_POST[$k]??''));}
function exigir($ok,$msg='Dados inválidos.'){if(!$ok)throw new DomainException($msg);}
function ir($url='?'){header("Location: $url",true,303);exit;}
function anexo($k,$foto=false){
 $f=$_FILES[$k]??[];
 exigir(($f['error']??1)===0&&$f['size']<=3000000,'Envie um arquivo de até 3 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 exigir(in_array($mime,['image/png','image/jpeg'])||(!$foto&&$mime==='application/pdf'),'Use JPG, PNG ou PDF (somente imagem para selfie).');
 return [file_get_contents($f['tmp_name']),$mime];
}
function linhas($id){return LinhaModel::listarPorMovimento((int)$id);}
function baixa($m,$file,$mime,$foto=null,$assinatura=false){
 global $ip;
 $id=$m['id'];
 foreach(linhas($id) as $l){
 exigir(ItemModel::atualizarSaldoSeDisponivel((int)$l['item'],(int)$l['qtd']),'Saldo insuficiente. Verifique o estoque.');
 }
 $reg=json_encode(['ip'=>$ip,'via'=>$assinatura?'PIN e assinatura':'comprovante','sha256'=>hash('sha256',$file),'foto'=>$foto?hash('sha256',$foto):null,'itens'=>linhas($id)],JSON_UNESCAPED_UNICODE);
 MovimentoModel::confirmarRecebimento((int)$id,$file,$mime,$foto,$reg);
}
function saldoEntrega($id,$item){
 return LinhaModel::saldoRestanteDaEntrega((int)$id,(int)$item);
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
require_once __DIR__.'/App/Views/helpers.php';
require_once __DIR__.'/App/Models/PessoaModel.php';
require_once __DIR__.'/App/Models/ItemModel.php';
require_once __DIR__.'/App/Models/OperadorModel.php';
require_once __DIR__.'/App/Models/TentativaModel.php';
require_once __DIR__.'/App/Models/MovimentoModel.php';
require_once __DIR__.'/App/Models/LinhaModel.php';
require_once __DIR__.'/App/Controllers/AuthController.php';
$id=(int)($_GET['id']??0);$v=$_GET['v']??'inicio';$a=p('a');
$ip=$_SERVER['REMOTE_ADDR'];
$token=(string)($_GET['assinar']??'');
if($_SERVER['REQUEST_METHOD']==='POST')exigir(hash_equals($csrf,p('csrf')),'Sessão expirada. Reabra a página.');
if($token!==''){
 $db->beginTransaction();
 $m=MovimentoModel::buscarTokenPendente(hash('sha256',$token));
 exigir($m,'Link vencido, usado ou bloqueado.');
 $e=PessoaModel::buscarPorId((int)$m['pessoa'],true);
 exigir($e['ativo'],'Cadastro inativo.');
 if($a==='assinar'){
 $pin=p('pin');
 exigir(preg_match($e['sal']?'/^[0-9]{4,8}$/D':'/^[0-9]{6,10}$/D',$pin),'Use de 6 a 10 números.');
 if($e['pin']){
 $ok=$e['sal']?hash_equals($e['pin'],hash_pbkdf2('sha256',$pin,hex2bin($e['sal']),600000)):password_verify($pin,$e['pin']);
 if(!$ok){MovimentoModel::registrarFalha((int)$m['id']);$db->commit();throw new DomainException('PIN incorreto.');}
 }else{
 exigir($pin===p('repetir'),'Os PINs devem ser iguais.');
 PessoaModel::atualizarPin((int)$e['id'],password_hash($pin,PASSWORD_DEFAULT));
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
AuthController::handle($a, $ip, $c);
$campos=['pessoas'=>['nome'=>'Nome','matricula'=>'Matrícula','setor'=>'Setor','cargo'=>'Função','calcado'=>'Calçado','calca'=>'Calça','camisa'=>'Camisa','admissao'=>'Admissão','desligamento'=>'Desligamento','ativo'=>'Ativo (1 ou 0)'],'itens'=>['nome'=>'Descrição','codigo'=>'Código','categoria'=>'Categoria','unidade'=>'Unidade','minimo'=>'Estoque mínimo','marca'=>'Marca','ca'=>'CA','tamanho'=>'Tamanho','lote'=>'Lote']];
if($a){
 if($a==='sair'){session_destroy();ir();}
 $db->beginTransaction();$dest='?';
 if(isset($campos[$a])){
 $keys=array_keys($campos[$a]);$values=array_map('p',$keys);
 exigir($values[0]!==''&&$values[1]!==''&&($a==='itens'?ctype_digit(p('minimo')):in_array(p('ativo'),['0','1'],true)));
 $dados=array_combine($keys,$values);
 if($a==='pessoas')PessoaModel::salvar($dados,$id?:null);
 else ItemModel::salvar($dados,$id?:null);
 $dest="?v=$a";
 }elseif($a==='senha'||$a==='pin'){
 exigir(password_verify(p('atual'),OperadorModel::buscarSenha((int)$uid)??''),'Senha inválida.');
 if($a==='pin'){PessoaModel::limparPin($id);MovimentoModel::invalidarTokensDaPessoa($id);}
 else{exigir(strlen(p('nova'))>=12&&strlen(p('nova'))<=72);OperadorModel::atualizarSenha((int)$uid,password_hash(p('nova'),PASSWORD_DEFAULT));}
 }elseif(in_array($a,['Entrada','Entrega','Devolução'])){
 $pessoa=null;$origem=null;$nota=p('nota');
 if(!$origem&&$a!=='Devolução')exigir(p('fim'),'Formulário incompleto. Ative o JavaScript ou confira os limites do PHP.');
 if($a==='Entrega'){
 $pessoa=(int)p('pessoa');$funcionario=PessoaModel::buscarPorId($pessoa,true);exigir($funcionario&&$funcionario['ativo'],'Selecione um funcionário ativo.');
 }
 if($a==='Devolução'){
 $origem=$id;$o=MovimentoModel::buscarEntregaConfirmada($id);exigir($o&&$nota,'Informe o motivo.');$pessoa=$o['pessoa'];
 }
 $mid=MovimentoModel::criar($a,$a==='Entrega'?'Pendente':'Confirmado',$pessoa,$origem,agora(),(int)$uid,$nota);$n=0;
 foreach($_POST['qtd']??[] as $key=>$val){
 if($val===''||$val==='0')continue;
 exigir(ctype_digit($val)&&$val>0&&$val<=1000000);
 $i=ItemModel::buscarPorId((int)$key,true);exigir($i);
 if($origem)exigir($val<=saldoEntrega($origem,$key),'Quantidade superior ao saldo entregue.');
 if($a==='Entrega')exigir($val<=$i['saldo'],'Quantidade indisponível.');
 else ItemModel::adicionarSaldo((int)$key,(int)$val);
 $desc="{$i['codigo']} · {$i['nome']} ({$i['unidade']}) · {$i['marca']} · CA {$i['ca']} · Tam. {$i['tamanho']} · Lote {$i['lote']}";
 LinhaModel::inserir($mid,(int)$key,(int)$val,$desc);$n++;
 }
 exigir($n<=50,'Selecione até 50 itens.');exigir($n,'Preencha pelo menos uma quantidade.');$dest="?v=doc&id=$mid";
 }else{
 $m=MovimentoModel::buscarPendente($id);exigir($m,'Cautela indisponível.');
 if($a==='cancelar')MovimentoModel::cancelar($id);
 elseif($a==='gerar'){
 $t=bin2hex(random_bytes(32));MovimentoModel::gerarToken($id,hash('sha256',$t),time()+600);$_SESSION['link'][$id]=$t;
 }elseif($a==='confirmar'){[$file,$mime]=anexo('arquivo');baixa($m,$file,$mime);}
 else exigir(false);
 $dest="?v=doc&id=$id";
 }
 $db->commit();ir($dest);
}
if($v==='arquivo'||$v==='foto'){
 $r=MovimentoModel::buscarArquivo($id,$v);exigir($r&&!empty($r['dados']));
 $mime=$v==='foto'?(new finfo(FILEINFO_MIME_TYPE))->buffer($r['dados']):$r['mime'];
 header("Content-Type: $mime");header('Content-Disposition: '.($mime==='application/pdf'?'attachment':'inline')."; filename=$v-$id.".explode('/',$mime)[1]);exit($r['dados']);
}
if($v==='csv'){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=fichas.csv');
 $f=fopen('php://output','w');echo "\xEF\xBB\xBF";
 fputcsv($f,['Nome','Matrícula','Setor','Movimento','Origem','Data','Tipo','Estado','Item','Quantidade','Observação'],';','"','');
 foreach(MovimentoModel::listarParaExportacao() as $r)
 fputcsv($f,array_map(fn($s)=>preg_match('/^[\s]*[=+@-]/u',(string)$s)?"'".$s:$s,$r),';','"','');
 exit;
}
if(isset($campos[$v])){
 $emp=$v==='pessoas';$r=$id?($emp?PessoaModel::buscarPorId($id):ItemModel::buscarPorId($id)):['ativo'=>1,'minimo'=>0];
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
 foreach(($emp?PessoaModel::listarTodos():ItemModel::listarTodos()) as $x){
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
 foreach(PessoaModel::listarAtivos() as $r)echo "<option value='{$r['id']}'>".h($r['nome'].' • '.$r['matricula']).'</option>';
 echo '</select></label>';
 }
 campo('nota','Observação');echo '<input id=busca placeholder="Buscar item"><table><tr><th>Material<th>Saldo<th>Quantidade';
 foreach(ItemModel::listarTodos() as $r)echo '<tr><td>'.h(implode(' · ',[$r['codigo'],$r['nome'],$r['marca'],$r['tamanho'],$r['lote']]))."<td>{$r['saldo']}<td><input type=number min=0 data-item='{$r['id']}' name='qtd[{$r['id']}]'>";
 echo '</table><input type=hidden name=fim value=1>';botao($ent?'Emitir cautela':'Registrar entrada');
}elseif($v==='doc'){
 $m=MovimentoModel::buscarDetalhes($id);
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
 foreach(['Funcionários ativos'=>['pessoas',row('SELECT COUNT(*) AS total FROM pessoas WHERE ativo=1')['total']],'Itens no mínimo ou abaixo'=>['itens',ItemModel::contarNoMinimoOuAbaixo()],'Cautelas pendentes'=>['pendentes',MovimentoModel::contarPendentes()]] as $label=>[$url,$total])
 echo "<a href='?v=$url'><b>$total</b>$label</a>";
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
