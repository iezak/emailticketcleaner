<?php
// GPL-3.0-or-later. One ticket, only title/description and E-Mail followups.
namespace GlpiPlugin\Emailticketcleaner;

use Glpi\Toolbox\Sanitizer;
use Glpi\RichText\RichText;
use Ticket;
use ITILFollowup;
use Session;
use RuntimeException;

final class TicketCleanup
{
    public const DEFAULT_SCOPE = ['title','description','email'];
    private const MAX_ITEMS = 100;
    private const MAX_TOTAL_BYTES = 8000000;

    public static function scope(mixed $values): array
    {
        if (!is_array($values)) { return []; }
        return array_values(array_filter(self::DEFAULT_SCOPE, static fn($v)=>in_array($v,$values,true)));
    }

    // Match the stored source label used by GLPI for the timeline badge.
    // No inference from message contents or author, no fallback to unknown sources.
    public static function isEmailSource(string $name): bool
    {
        $name = mb_strtolower(trim($name),'UTF-8');
        return preg_match('/\Ae[\s\p{Pd}]?mail\z/uD',$name) === 1;
    }

    private static function emailIds(): array
    {
        global $DB;
        $ids = [];
        foreach ($DB->request(['SELECT'=>['id','name'],'FROM'=>'glpi_requesttypes']) as $row) {
            if ((int)$row['id'] > 0 && self::isEmailSource(Sanitizer::decodeHtmlSpecialChars((string)$row['name']))) {
                $ids[] = (int)$row['id'];
            }
        }
        sort($ids);
        return $ids;
    }

    private static function authorizedTicket(int $id): Ticket
    {
        $t = new Ticket();
        if (!$t->getFromDB($id) || !$t->can($id, READ) || !$t->can($id, UPDATE)) {
            throw new RuntimeException('ticket-access');
        }
        return $t;
    }

    private static function authorizedFollowup(int $id, int $ticket, array $mailIds): ?ITILFollowup
    {
        $f = new ITILFollowup();
        if (!$f->getFromDB($id) || ($f->fields['itemtype'] ?? null) !== Ticket::class
            || (int)($f->fields['items_id'] ?? 0) !== $ticket
            || !in_array((int)($f->fields['requesttypes_id'] ?? 0),$mailIds,true)
            || !$f->can($id, READ) || !$f->can($id, UPDATE)) {
            return null;
        }
        return $f;
    }

    private static function entry(string $type, object $item, array $scope, array $settings, array $rules): array
    {
        $id = (int)$item->getID();
        $raw = (string)$item->fields['content'];
        $rawTitle = $type === 'ticket' ? (string)$item->fields['name'] : '';
        $old = Sanitizer::decodeHtmlSpecialChars($raw);
        $title = Sanitizer::decodeHtmlSpecialChars($rawTitle);
        $html = RichText::isRichTextHtmlContent($old);
        $p = ManualPreview::calculate($old,$title,$html,$settings,$rules);
        if ($type === 'ticket') {
            if (!in_array('title',$scope,true)) {
                $p['title'] = $title;
                $p['applied'] = array_values(array_diff($p['applied'],['title-rules']));
            }
            if (!in_array('description',$scope,true)) {
                $p['body'] = $old;
                $p['applied'] = array_values(array_intersect($p['applied'],['title-rules']));
            }
        } else {
            $p['title'] = '';
        }
        return [
            'key'=>$type.'-'.$id, 'type'=>$type, 'id'=>$id,
            'old'=>$old, 'title'=>$title, 'html'=>$html, 'preview'=>$p,
            'changed'=>$p['safe'] && ($old !== $p['body'] || $title !== $p['title']),
            'snapshot'=>hash('sha256',serialize([$type,$id,$raw,$rawTitle,
                $item->fields['requesttypes_id'] ?? null,$item->fields['date_mod'] ?? null])),
        ];
    }

    public static function plan(int $id, array $scope, array $settings, array $rules): array
    {
        global $DB;
        Session::checkRight(Settings::RIGHT, UPDATE);
        $scope = self::scope($scope);
        if ($scope === []) { throw new RuntimeException('empty-scope'); }
        $ticket = self::authorizedTicket($id);
        $entries = [];
        $total = 0;
        if (in_array('title',$scope,true) || in_array('description',$scope,true)) {
            $total += strlen((string)$ticket->fields['content']);
            $entries[] = self::entry('ticket',$ticket,$scope,$settings,$rules);
        }
        if (in_array('email',$scope,true)) {
            $mailIds = self::emailIds();
            if ($mailIds !== []) {
                $count = 0;
                foreach ($DB->request([
                    'SELECT'=>['id'],'FROM'=>'glpi_itilfollowups',
                    'WHERE'=>['itemtype'=>Ticket::class,'items_id'=>$id,'requesttypes_id'=>$mailIds],
                    'ORDER'=>['id ASC'],'LIMIT'=>self::MAX_ITEMS+1,
                ]) as $row) {
                    if (++$count > self::MAX_ITEMS) { throw new RuntimeException('too-many-followups'); }
                    $item = self::authorizedFollowup((int)$row['id'],$id,$mailIds);
                    if ($item === null) { continue; } // never expose unauthorized content
                    $total += strlen((string)$item->fields['content']);
                    if ($total > self::MAX_TOTAL_BYTES) { throw new RuntimeException('preview-too-large'); }
                    $entries[] = self::entry('followup',$item,$scope,$settings,$rules);
                }
            }
        }
        return $entries;
    }

    public static function fingerprint(int $id, array $scope, array $entries, array $settings, array $rules): string
    {
        // Include configuration and all eligible rows, even unchanged ones.
        ksort($settings);
        return hash('sha256',serialize([$id,$scope,$entries,$settings,$rules]));
    }

    public static function selected(array $entries, mixed $keys): array
    {
        if (!is_array($keys) || $keys === []) { throw new RuntimeException('empty-selection'); }
        $allowed = [];
        foreach ($entries as $entry) {
            if ($entry['changed']) { $allowed[$entry['key']] = $entry; }
        }
        $out = [];
        foreach ($keys as $key) {
            if (!is_string($key) || !isset($allowed[$key])) { throw new RuntimeException('invalid-selection'); }
            $out[$key] = $allowed[$key];
        }
        // Followups first, ticket last: native followup edits can update parent date_mod.
        return array_values(array_merge(
            array_filter($out,static fn($e)=>$e['type']==='followup'),
            array_filter($out,static fn($e)=>$e['type']==='ticket')
        ));
    }

    public static function apply(int $id, array $entries, array $scope, array $settings, array $rules): array
    {
        Session::checkRight(Settings::RIGHT, UPDATE);
        $done = [];
        foreach ($entries as $entry) {
            try {
                $ticket = self::authorizedTicket($id);
                $item = $entry['type'] === 'ticket' ? $ticket
                    : self::authorizedFollowup($entry['id'],$id,self::emailIds());
                if ($item === null) { throw new RuntimeException('followup-access'); }
                $current = self::entry($entry['type'],$item,$scope,$settings,$rules);
                // Parent date_mod may have changed due to our own followup update;
                // compare actual ticket content and preview instead of timestamp then.
                if ($entry['type'] === 'ticket' && $done !== []) {
                    unset($entry['snapshot'],$current['snapshot']);
                }
                if ($current !== $entry || !$current['changed']) { throw new RuntimeException('stale-item'); }
                $update = ['id'=>$entry['id'],'_disablenotif'=>true];
                if ($entry['old'] !== $entry['preview']['body']) {
                    $update['content'] = Sanitizer::sanitize($entry['preview']['body']);
                }
                if ($entry['type']==='ticket' && $entry['title'] !== $entry['preview']['title']) {
                    $update['name'] = Sanitizer::sanitize($entry['preview']['title']);
                }
                if (!$item->update($update)) { throw new RuntimeException('update-refused'); }
                $done[] = $entry['key'];
                Log::write($entry['type'],'manual-update',['id'=>$entry['id'],'ticket'=>$id,'user'=>(int)Session::getLoginUserID()]);
            } catch (\Throwable $e) {
                Log::write('tools','manual-stopped',['ticket'=>$id,'done'=>count($done),'exception'=>$e::class]);
                return ['done'=>$done,'complete'=>false];
            }
        }
        return ['done'=>$done,'complete'=>true];
    }
}
