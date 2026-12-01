<?php
declare(strict_types=1);

namespace Blog\Core;

final class Slugger
{
    public static function fromText(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $value = strtolower($ascii === false ? $value : $ascii);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $value), '-');
        return $slug !== '' ? $slug : 'article';
    }
}
