<?php
spl_autoload_register(static function ($name) {
    $prefix='GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name,$prefix)) { require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($name,strlen($prefix))).'.php'; }
});
use GlpiPlugin\Emailticketcleaner\TicketCleanup;
function check($ok,$name) { if (!$ok) { fwrite(STDERR,"FAIL: $name\n"); exit(1); } echo "OK: $name\n"; }
foreach (['E-Mail','Email','e-mail','E mail',' E‑Mail '] as $label) { check(TicketCleanup::isEmailSource($label),'email source '.$label); }
foreach (['Manual','Portal','Telefone','API','Not E-Mail','E-Mail manual',''] as $label) { check(!TicketCleanup::isEmailSource($label),'non-email excluded '.$label); }
check(TicketCleanup::scope(['email','task','solution','manual','description'])===['description','email'],'only eligible scopes');
$entries=[['key'=>'ticket-12','type'=>'ticket','changed'=>true],['key'=>'followup-5','type'=>'followup','changed'=>true],['key'=>'followup-6','type'=>'followup','changed'=>false]];
check(array_column(TicketCleanup::selected($entries,['ticket-12','followup-5']),'key')===['followup-5','ticket-12'],'selected followups first');
foreach ([['followup-6'],['followup-7'],['task-5'],[]] as $bad) {
    $rejected=false;
    try { TicketCleanup::selected($entries,$bad); } catch (RuntimeException) { $rejected=true; }
    check($rejected,'unpreviewed or unchanged selection refused');
}
$a=TicketCleanup::fingerprint(12,['email'],$entries,['x'=>'1'],[]);
check($a!==TicketCleanup::fingerprint(12,['email'],$entries,['x'=>'0'],[]),'configuration change invalidates preview');
$entries[1]['changed']=false;
check($a!==TicketCleanup::fingerprint(12,['email'],$entries,['x'=>'1'],[]),'item change invalidates preview');
