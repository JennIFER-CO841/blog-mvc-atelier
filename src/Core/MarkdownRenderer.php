<?php
declare(strict_types=1);

namespace Blog\Core;

use League\CommonMark\CommonMarkConverter;

final class MarkdownRenderer
{
    public const MAX_BYTES = 500000;

    private static ?CommonMarkConverter $converter = null;

    public static function toHtml(string $markdown): string
    {
        return self::converter()->convert($markdown)->getContent();
    }

    public static function toPlainText(string $markdown): string
    {
        $text = html_entity_decode(strip_tags(self::toHtml($markdown)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    private static function converter(): CommonMarkConverter
    {
        return self::$converter ??= new CommonMarkConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
            'max_delimiters_per_line' => 500,
        ]);
    }
}
