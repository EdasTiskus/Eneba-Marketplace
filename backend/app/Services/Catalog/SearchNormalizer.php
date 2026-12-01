<?php

namespace App\Services\Catalog;

/**
 * Normalizes a search query exactly like the products.search_text generated
 * column normalizes titles (see the add_search_to_products migration):
 *   lowercase -> remove apostrophes -> other non [a-z0-9] runs become one space.
 * Both sides must use the same rules, or "Baldur's" could never match "baldurs".
 */
class SearchNormalizer
{
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = str_replace(["'", '’'], '', $text);
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text);

        return trim($text);
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        $normalized = self::normalize($text);

        return $normalized === '' ? [] : array_values(array_unique(explode(' ', $normalized)));
    }
}
