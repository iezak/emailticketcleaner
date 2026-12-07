<?php
// London GLPI 10 compatibility layer. GPL-3.0-or-later.
namespace GlpiPlugin\Emailticketcleaner;

use Document;
use RuntimeException;

final class LegacyImages
{
    private array $markers = [];

    // Translate only actual attachments referenced by core's <p>#tag#</p>.
    public function normalize(string $html, array $input): string
    {
        $this->markers = [];
        if (!is_array($input['_tag'] ?? null) || !is_array($input['_filename'] ?? null)) {
            return $html;
        }
        foreach ($input['_tag'] as $key => $tag) {
            if (!isset($input['_filename'][$key]) || !is_string($tag)
                || !preg_match('/\A[a-zA-Z0-9_.-]{1,128}\z/D', $tag)) {
                continue;
            }
            $token = Document::getImageTag($tag);
            $id = 'ldn-glpi10-' . $tag;
            if (str_contains($html, $id)) {
                continue;
            }
            $pattern = '~(<p(?:\s[^>]*)?>)\s*' . preg_quote($token, '~') . '\s*(</p>)~i';
            $next = preg_replace($pattern, '$1<img id="' . $id . '">$2', $html, -1, $count);
            if ($next === null) {
                throw new RuntimeException('Legacy image normalization failed');
            }
            if ($count > 0) {
                $this->markers[$id] = ['tag' => $tag, 'token' => $token];
                $html = $next;
            }
        }
        return $html;
    }

    public function count(): int
    {
        return count($this->markers);
    }

    public function restore(string $html): string
    {
        foreach ($this->markers as $id => $entry) {
            $html = str_replace(
                ['<img id="' . $id . '">', '<img id="' . $id . '"/>', '<img id="' . $id . '" />'],
                $entry['token'],
                $html
            );
            if (str_contains($html, $id)) {
                throw new RuntimeException('Legacy image restoration failed');
            }
        }
        return $html;
    }

    public function removedTags(array $removed, string $restored): array
    {
        $tags = [];
        foreach ($removed as $id) {
            $tag = $this->markers[$id]['tag'] ?? $id;
            if (is_string($tag) && $tag !== '' && !str_contains($restored, $tag)) {
                $tags[] = $tag;
            }
        }
        return array_values(array_unique($tags));
    }
}
