<?php
// GPL-3.0-or-later. Pure preview logic, no writes.
namespace GlpiPlugin\Emailticketcleaner;

final class ManualPreview
{
    public static function calculate(string $body, string $title, bool $html, array $settings, array $rules): array
    {
        $r = (new Cleaner($settings, $rules, true))->clean($body, $html, $title);
        $min = max(1, (int) ($settings[Settings::MIN_REMAINING_CHARS] ?? 1));
        $safe = Cleaner::visibleTextLength($r->content, $html) >= $min || Cleaner::hasImage($r->content);
        // Do not store internal normalization tags or delete documents in manual mode.
        return [
            'body' => $safe ? $r->content : $body,
            'title' => $safe && $r->title !== null && mb_strlen($r->title) <= 255 ? $r->title : $title,
            'safe' => $safe,
            'applied' => $r->applied,
        ];
    }

    public static function fingerprint(int $id, string $oldBody, string $oldTitle, array $preview): string
    {
        return hash('sha256', serialize([$id, $oldBody, $oldTitle, $preview]));
    }

    // Render previews as plain text, never executable markup or remote resources.
    public static function display(string $body, bool $html): string
    {
        if (!$html) { return $body; }
        $body = preg_replace('~<img\b[^>]*>~i', '[imagem]', $body) ?? $body;
        $body = preg_replace('~</(?:p|div|li|tr|h[1-6])>|<br\s*/?>~i', "\n", $body) ?? $body;
        return html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
