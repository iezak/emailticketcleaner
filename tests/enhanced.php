<?php
spl_autoload_register(static function ($name) {
    $prefix='GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name,$prefix)) { require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($name,strlen($prefix))).'.php'; }
});
use GlpiPlugin\Emailticketcleaner\Cleaner;
use GlpiPlugin\Emailticketcleaner\Settings;
use GlpiPlugin\Emailticketcleaner\HashImages;
use GlpiPlugin\Emailticketcleaner\ManualPreview;
function check($ok,$name) { if (!$ok) { fwrite(STDERR,"FAIL: $name\n"); exit(1); } echo "OK: $name\n"; }
$s=Settings::getDefaults();
$rules=[['id'=>1,'pattern'=>'ABC([0-9]+)','target'=>'body','replacement'=>'ITEM-$1']];
$r=(new Cleaner($s,$rules))->clean('<p>ABC123</p>',true,null);
check(str_contains($r->content,'ITEM-123'),'replacement with capture');
$rules=[['id'=>1,'pattern'=>'ABC','target'=>'body','replacement'=>'<script>alert(1)</script>']];
$r=(new Cleaner($s,$rules))->clean('<p>ABC</p>',true,null);
check(!str_contains($r->content,'<script>') && str_contains($r->content,'&lt;script&gt;'),'replacement does not introduce markup');
$r=(new Cleaner($s,[['id'=>1,'pattern'=>'ABC','target'=>'body']]))->clean('Teste ABC',false,null);
check(!str_contains($r->content,'ABC'),'legacy removal unchanged');
$p=ManualPreview::calculate('Preciso de ajuda'."\nAtenciosamente\nEquipe",'Título',false,$s,[]);
check($p['safe'] && $p['body']==='Preciso de ajuda','manual preview');
check(ManualPreview::fingerprint(1,'original','title',$p)!==ManualPreview::fingerprint(1,'edited','title',$p),'stale preview rejected by fingerprint');
check(HashImages::parse(str_repeat('A',64))===[str_repeat('a',64)] && HashImages::parse('bad')===null,'hash validation');
$dir=sys_get_temp_dir().'/etc-test-'.bin2hex(random_bytes(8)); mkdir($dir);
try {
    file_put_contents($dir.'/logo.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l1sAAAAASUVORK5CYII='));
    file_put_contents($dir.'/file.pdf','%PDF-1.7 test document');
    $hash=HashImages::digest($dir.'/logo.png');
    check($hash!==null && HashImages::digest($dir.'/file.pdf')===null,'image hash only');
    $s[Settings::IGNORE_IMAGE_HASHES]=$hash;
    $s[Settings::DROP_CUT_IMAGES]='1';
    $input=['_filename'=>['logo'=>'logo.png','pdf'=>'file.pdf','outside'=>'../logo.png'],'_tag'=>['logo'=>'tag1','pdf'=>'tag2','outside'=>'tag3']];
    check(HashImages::knownTags($input,$s,$dir)===['tag1'],'exact image match, PDF and traversal retained');
    check(HashImages::stripKnownReferences('<img id="ldn-glpi10-tag1"><img id="ldn-glpi10-tag2">',['tag1'])==='<img id="ldn-glpi10-tag2">','only matched reference removed');
    $s[Settings::DROP_CUT_IMAGES]='0';
    check(HashImages::knownTags($input,$s,$dir)===[],'drop disabled');
} finally { unlink($dir.'/logo.png'); unlink($dir.'/file.pdf'); rmdir($dir); }
