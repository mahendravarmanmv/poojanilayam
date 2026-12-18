<?php

namespace App\Support;

/**
 * Builds the plain-text part of an email from its HTML, so every Pooja Go email is sent as
 * HTML + text (better inbox placement, readable in text-only mail apps).
 * Anything between <!--text:skip--> and <!--/text:skip--> (hidden preheader, logo) is left out.
 */
class EmailText
{
    public static function fromHtml(string $html): string
    {
        $text = preg_replace('/<!--text:skip-->.*?<!--\/text:skip-->/s', '', $html) ?? $html;
        $text = preg_replace('/<(head|style|script|title)\b[^>]*>.*?<\/\1>/is', '', $text) ?? $text;

        // HTML whitespace (indentation, line breaks) means nothing; the tags below set the lines.
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        // Links: "Label: https://..." (or just the address when the label is the address).
        $text = preg_replace_callback('/<a\b[^>]*href=("|\')(.*?)\1[^>]*>(.*?)<\/a>/is', function ($m) {
            $label = trim(html_entity_decode(strip_tags($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $href = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                return $label;
            }

            $plain = $label === '' || $label === $href || $label === parse_url($href, PHP_URL_HOST);

            return $plain ? $href : $label . ': ' . $href;
        }, $text) ?? $text;

        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/(p|h[1-6]|tr|li|table|div)>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/td>/i', '   ', $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_map(fn ($line) => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line) ?? $line), explode("\n", $text));
        $text = preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)) ?? '';

        return trim($text) . "\n";
    }
}
