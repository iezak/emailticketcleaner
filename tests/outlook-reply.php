<?php
spl_autoload_register(static function ($name) {
    $prefix = 'GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name, $prefix)) {
        require dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($name, strlen($prefix))).'.php';
    }
});
use GlpiPlugin\Emailticketcleaner\Cleaner;
use GlpiPlugin\Emailticketcleaner\Settings;
function check($ok, $name) {
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    echo "OK: $name\n";
}
$s=Settings::getDefaults();
$s[Settings::MIN_REMAINING_CHARS]='10';
$c=new Cleaner($s, []);
$body='<div id="Signature"><p>Bom dia,</p><p><br></p><p>Realizei os procedimentos solicitados, mas o problema continua.</p><p>Atenciosamente,</p><p><img id="logo"></p></div><div id="divRplyFwdMsg"><p>De: remetente</p><p>Mensagem anterior</p></div>';
$r=$c->clean($body,true,null);
check(str_contains($r->content,'o problema continua') && str_contains($r->content,'Bom dia'), 'greeting and new reply retained');
check(!str_contains($r->content,'Mensagem anterior') && !str_contains($r->content,'Atenciosamente') && !str_contains($r->content,'logo'), 'history and signature removed');
check(in_array('quote',$r->applied,true) && in_array('signoff',$r->applied,true), 'explicit quote then sign-off');
$body='<div id="Signature"><p>Bom dia,</p><p><br></p><p>O sistema segue apresentando erros.</p></div><div class="gmail_quote">Mensagem anterior</div>';
$r=$c->clean($body,true,null);
check(str_contains($r->content,'apresentando erros') && !str_contains($r->content,'Mensagem anterior'), 'blank paragraph not treated as signature');
$body='<p>Oi</p><div id="divRplyFwdMsg">Histórico que não pode ser removido com segurança pelo limite configurado.</div>';
$r=$c->clean($body,true,null);
check(str_contains($r->content,'Histórico'), 'minimum enforced before cut');
$body='<p>Mensagem inicial suficientemente longa.</p><div id="Signature"><p><br></p><p>Atenciosamente,</p><p>Equipe TI</p></div>';
$r=$c->clean($body,true,null);
check(str_contains($r->content,'Mensagem inicial') && !str_contains($r->content,'Equipe TI'), 'ordinary signature still removed');
