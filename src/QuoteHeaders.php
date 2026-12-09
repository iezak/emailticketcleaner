<?php
// GPL-3.0-or-later. Conservative legacy Outlook header recognition.
namespace GlpiPlugin\Emailticketcleaner;

use DOMElement;
use DOMNode;
use DOMText;

final class QuoteHeaders
{
    public static function find(array $lines): ?int
    {
        $nonempty = [];
        foreach ($lines as $i => $line) {
            $line = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $line) ?? '');
            if ($line !== '') { $nonempty[] = [$i, $line]; }
        }
        for ($i = 0, $n = count($nonempty); $i + 3 < $n; $i++) {
            [$original, $from] = $nonempty[$i];
            $sent = $nonempty[$i + 1][1];
            $to = $nonempty[$i + 2][1];
            $subject = $nonempty[$i + 3][1];
            $pt = preg_match('/^De\s*:/iu', $from) === 1;
            $en = preg_match('/^From\s*:/iu', $from) === 1;
            if ((!$pt && !$en) || !preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $from)) { continue; }
            if (!preg_match($pt ? '/^(?:Enviad[ao](?:\s+em)?|Data)\s*:\s*\S/iu' : '/^Sent\s*:\s*\S/iu', $sent)
                || !preg_match('/\b(?:19|20)\d{2}\b/u', $sent) || !preg_match('/\b\d{1,2}:\d{2}\b/u', $sent)) { continue; }
            if (!preg_match($pt ? '/^Para\s*:\s*\S/iu' : '/^To\s*:\s*\S/iu', $to)) { continue; }
            if (preg_match($pt ? '/^(?:Cc|Cópia)\s*:\s*\S/iu' : '/^Cc\s*:\s*\S/iu', $subject)) { $subject = $nonempty[$i + 4][1] ?? ''; }
            if (!preg_match($pt ? '/^Assunto\s*:\s*\S/iu' : '/^Subject\s*:\s*\S/iu', $subject)) { continue; }
            if (max(strlen($from), strlen($sent), strlen($to), strlen($subject)) > 2048) { continue; }
            return $original;
        }
        return null;
    }

    // Keep first visible node per rendered line; preserve the DOM.
    public static function htmlLines(DOMElement $root): array
    {
        $lines = [];
        $text = '';
        $start = null;
        $visited = 0;
        $aborted = false;
        $flush = static function () use (&$lines, &$text, &$start): void {
            if (trim($text) !== '' && $start !== null) {
                $lines[] = ['text' => $text, 'start' => $start, 'image' => false];
            }
            $text = '';
            $start = null;
        };
        $walk = static function (DOMNode $node, int $depth) use (&$walk, &$visited, &$aborted, &$text, &$start, &$lines, $flush): void {
            if (++$visited > 100000 || $depth > 128) { $aborted = true; return; }
            if ($aborted) { return; }
            if ($node instanceof DOMText) {
                $part = preg_replace('/[\s\p{Z}]+/u', ' ', $node->data);
                if ($part === null) { $aborted = true; return; }
                if ($start === null && trim($part) !== '') { $start = $node; }
                $text .= $part;
                return;
            }
            if (!$node instanceof DOMElement) { return; }
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script','style','head','template'], true)) { return; }
            if ($tag === 'img') {
                $flush();
                $lines[] = ['text'=>'[image]', 'start'=>$node, 'image'=>true];
                return;
            }
            $boundary = in_array($tag, ['br','hr','p','div','li','ul','ol','blockquote','pre','table','tr','td','th','tbody','thead','tfoot','h1','h2','h3','h4','h5','h6'], true);
            if ($boundary) { $flush(); }
            foreach ($node->childNodes as $child) { $walk($child, $depth + 1); }
            if ($boundary) { $flush(); }
        };
        foreach ($root->childNodes as $node) { $walk($node, 0); }
        $flush();
        return $aborted ? [] : $lines;
    }
}
