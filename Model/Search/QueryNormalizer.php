<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

/**
 * Cleans what customers type into city, point and street lookups.
 */
class QueryNormalizer
{
    public const MIN_LENGTH = 2;
    // longer input is not a name; it only makes the lookup more expensive
    public const MAX_LENGTH = 100;
    private const REF_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    // customers type any of these; the directory may store another one
    private const APOSTROPHES = ["'", '’', 'ʼ', '`'];

    /**
     * Spellings of the query to search with.
     *
     * @param string $query
     * @return list<string> the trimmed query in every apostrophe spelling; [] when it is too short
     */
    public static function variants(string $query): array
    {
        $query = self::clean($query);
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }
        $variants = [$query];
        foreach (self::APOSTROPHES as $apostrophe) {
            $variants[] = str_replace(self::APOSTROPHES, $apostrophe, $query);
        }

        return array_values(array_unique($variants));
    }

    /**
     * Trimmed, single-spaced, at most MAX_LENGTH characters.
     *
     * @param string $query
     * @return string
     */
    public static function clean(string $query): string
    {
        return mb_substr(trim((string)preg_replace('/\s+/u', ' ', $query)), 0, self::MAX_LENGTH);
    }

    /**
     * Whether the value looks like a Nova Poshta Ref (GUID).
     *
     * @param string $value
     * @return bool
     */
    public static function isRef(string $value): bool
    {
        return (bool)preg_match(self::REF_PATTERN, $value);
    }

    /**
     * Escape LIKE wildcards in a user query.
     *
     * @param string $value
     * @return string
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
