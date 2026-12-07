<?php
// Standalone regression test: GLPI 10 sanitizer may turn a Message into a string.
namespace Laminas\Mail\Storage { class Message {} }
namespace {
    use GlpiPlugin\Emailticketcleaner\ImportHook;
    class MailCollector {
        public function collect(array $input): bool {
            return ImportHook::isMailCollectorInput($input);
        }
    }
    require __DIR__.'/../src/ImportHook.php';
    $input = ['_mailgate'=>1, '_auto_import'=>1, '_message'=>'sanitized message', 'content'=>'test'];
    $collector = new MailCollector();
    function check($ok, $name) {
        if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
        echo "OK: $name\n";
    }
    check($collector->collect($input), 'sanitized string inside collector accepted');
    check(!ImportHook::isMailCollectorInput($input), 'spoofed manual/API input denied');
    $input['_message'] = new \Laminas\Mail\Storage\Message();
    check($collector->collect($input), 'message object inside collector accepted');
    check(!ImportHook::isMailCollectorInput($input), 'object without collector denied');
    unset($input['_mailgate']);
    check(!$collector->collect($input), 'missing collector id denied');
    $input['_mailgate']=1;
    unset($input['_auto_import']);
    check(!$collector->collect($input), 'missing import flag denied');
}
