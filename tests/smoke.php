<?php
// GPL-3.0-or-later. Standalone tests; no GLPI bootstrap.
spl_autoload_register(static function ($name) {
    $prefix = 'GlpiPlugin\\Emailticketcleaner\\';
    if (str_starts_with($name, $prefix)) {
        require dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($name, strlen($prefix))).'.php';
    }
});
use GlpiPlugin\Emailticketcleaner\Cleaner;
use GlpiPlugin\Emailticketcleaner\Settings;
use GlpiPlugin\Emailticketcleaner\Pattern;
function verify(bool $ok, string $name): void {
    if (!$ok) { fwrite(STDERR, "FALHA: $name\n"); exit(1); }
    echo "OK: $name\n";
}
$s = Settings::getDefaults();
verify(!Settings::isEnabled($s, Settings::APPLY_CLEANING), 'simulação padrão');
verify(!Settings::isEnabled($s, Settings::DROP_CUT_IMAGES), 'anexos preservados');
$c = new Cleaner($s, []);
$r = $c->clean("Preciso de ajuda com a impressora.\n\nAtenciosamente,\nEquipe de suporte", false, null);
verify(str_contains($r->content, 'impressora') && !str_contains($r->content, 'Equipe de suporte'), 'assinatura PT-BR');
$r = $c->clean('<p>Problema de acesso</p><div class="gmail_signature">Assinatura <img id="logo-01"></div>', true, null);
verify(str_contains($r->content, 'Problema de acesso') && !str_contains($r->content, 'Assinatura'), 'assinatura HTML');
$r = $c->clean('<p>Segue a captura:</p><p><img id="capture-01"></p><div class="gmail_quote">Mensagem antiga</div>', true, null);
verify(str_contains($r->content, 'capture-01') && !str_contains($r->content, 'Mensagem antiga'), 'captura preservada');
verify(Pattern::getProblem('(') !== null, 'regex inválida rejeitada');
echo "TESTES ISOLADOS OK\n";
