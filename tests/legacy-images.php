<?php
spl_autoload_register(static function ($name) {
    $prefix = 'GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name, $prefix)) {
        require dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($name, strlen($prefix))).'.php';
    }
});
class Document { public static function getImageTag($tag) { return '#'.$tag.'#'; } }
use GlpiPlugin\Emailticketcleaner\LegacyImages;
use GlpiPlugin\Emailticketcleaner\Cleaner;
use GlpiPlugin\Emailticketcleaner\Settings;
use GlpiPlugin\Emailticketcleaner\ImportHook;
function check($ok, $name) {
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    echo "OK: $name\n";
}
$input = ['_filename'=>['capture.png'=>'capture.png','logo.png'=>'logo.png','file.pdf'=>'file.pdf','extra.png'=>'extra.png'],
    '_tag'=>['capture.png'=>'abc-111.01','logo.png'=>'abc-222.02','extra.png'=>'abc-333.03']];
$html = '<p>Segue captura para analisar.</p><p>#abc-111.01#</p><p>Atenciosamente,</p><p>Equipe TI</p><p>#abc-222.02#</p>';
$l = new LegacyImages();
$normalized = $l->normalize($html, $input);
check($l->count()===2, 'only referenced legacy images normalized');
$r = (new Cleaner(Settings::getDefaults(), []))->clean($normalized,true,null);
$restored = $l->restore($r->content);
check(str_contains($restored,'#abc-111.01#') && !str_contains($restored,'#abc-222.02#'), 'capture retained, signature logo removed');
check(!str_contains($restored,'ldn-glpi10-'), 'internal markers never saved');
$removed = $l->removedTags($r->removed_image_tags,$restored);
check($removed===['abc-222.02'], 'only removed document tag identified');
$input['content']=$restored;
$out=ImportHook::pruneImages($input,$removed);
check(!isset($out['_filename']['logo.png']) && isset($out['_filename']['file.pdf'],$out['_filename']['capture.png'],$out['_filename']['extra.png']), 'preserve PDF, capture and unrelated image');
$html = '<p>Segue captura para analisar.</p><p>#abc-111.01#</p><p>Atenciosamente,</p><p>#abc-111.01#</p>';
$r = (new Cleaner(Settings::getDefaults(), []))->clean($l->normalize($html,$input),true,null);
check($l->removedTags($r->removed_image_tags,$l->restore($r->content))===[], 'shared image still in body must be preserved');
