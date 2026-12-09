<?php
spl_autoload_register(static function ($name) {
    $prefix = 'GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name,$prefix)) { require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($name,strlen($prefix))).'.php'; }
});
use GlpiPlugin\Emailticketcleaner\Cleaner;
use GlpiPlugin\Emailticketcleaner\Settings;
use GlpiPlugin\Emailticketcleaner\ManualPreview;
function check($ok,$name) { if (!$ok) { fwrite(STDERR,"FAIL: $name\n"); exit(1); } echo "OK: $name\n"; }
$s=Settings::getDefaults();
$headers=['De: suporte@example.com <suporte@example.com>','Enviada em: quinta-feira, 3 de dezembro de 2026 12:45','Para: Pessoa <pessoa@example.com>','Assunto: Chamado anterior'];
$reply="Olá\n\nAinda restam dúvidas sobre o projeto.\nNo aguardo,";
$plain=$reply."\n\n".implode("\n",$headers)."\n\nMensagem antiga.";
$p=ManualPreview::calculate($plain,'Chamado',false,$s,[]);
check($p['body']===$reply && in_array('quote-header',$p['applied'],true),'plain PT legacy history');
$escape=static fn($v)=>htmlspecialchars($v,ENT_QUOTES,'UTF-8');
$start='<div class="WordSection1"><p>Olá</p><p><img id="capture" src="cid:capture"></p><p>Ainda restam dúvidas sobre o projeto.</p><p>No aguardo,</p><p></p><p><img id="logo" src="cid:sample"></p><p></p>';
$quote='<div><div style="border-top:solid #E1E1E1 1pt"><p>';
foreach ($headers as $i=>$line) { [$label,$value]=explode(':',$line,2); $quote.='<b><span>'.$label.':</span></b><span>'.$escape($value).'</span>'.($i<3?'<br>':''); }
$quote.='</p></div></div><table><tr><td>Mensagem antiga.</td></tr></table></div>';
$html=$start.$quote;
$p=ManualPreview::calculate($html,'Chamado',true,$s,[]);
check(str_contains($p['body'],'Ainda restam') && str_contains($p['body'],'No aguardo') && str_contains($p['body'],'id="capture"') && !str_contains($p['body'],'id="logo"') && !str_contains($p['body'],'Mensagem antiga') && !str_contains($p['body'],'suporte@example.com'),'Outlook spans and BR: retain closing and earlier capture; remove logo and history');
check(in_array('signature-after-closing',$p['applied'],true),'closing boundary logged');
$p=ManualPreview::calculate(str_replace('<p>No aguardo,</p>','<p>No aguardo, mas segue a imagem.</p>',$html),'Chamado',true,$s,[]);
check(str_contains($p['body'],'id="logo"') && !str_contains($p['body'],'Mensagem antiga'),'inline phrase is not a closing boundary');
$p=ManualPreview::calculate($start.'</div>','Chamado',true,$s,[]);
check(str_contains($p['body'],'id="logo"'),'no confirmed quote: image retained');
$incomplete="Texto legítimo.\nDe: suporte@example.com\nPara: Pessoa\nAssunto: configuração";
check(ManualPreview::calculate($incomplete,'Chamado',false,$s,[])['body']===$incomplete,'incomplete block retained');
$first=implode("\n",$headers)."\nMensagem antiga";
check(ManualPreview::calculate($first,'Chamado',false,$s,[])['body']===$first,'no content before header retained');
$s[Settings::QUOTE_MARKERS]='0';
check(ManualPreview::calculate($plain,'Chamado',false,$s,[])['body']===$plain,'quote switch respected');
$s[Settings::QUOTE_MARKERS]='1';
check((new Cleaner($s,[],true))->clean($plain,false,null)->content===$reply,'automatic import recognizes legacy history');
check((new Cleaner($s,[],true))->clean($html,true,null)->content===ManualPreview::calculate($html,'Chamado',true,$s,[])['body'],'automatic HTML and manual use same header recognition');
$english="Reply here.\nFrom: a@example.com\nSent: December 3, 2026 12:45 PM\nTo: B\nSubject: Earlier\nOld reply";
check(ManualPreview::calculate($english,'Ticket',false,$s,[])['body']==='Reply here.','English complete header');
