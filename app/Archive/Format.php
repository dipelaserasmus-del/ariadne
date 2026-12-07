<?php

namespace App\Archive;

/**
 * The year package, format 1: the contract with ΘΗΣΕΑΣ, which writes the packages ΑΡΙΑΔΝΗ reads
 * (docs/ARCHIVE-PACKAGE.md; the tables and the manifest's schema in resources/archive-format/1/, copied unchanged from
 * ΘΗΣΕΑΣ and compared with it by CI). ΑΡΙΑΔΝΗ never reads ΘΗΣΕΑΣ's code or database: only packages.
 */
final class Format
{
    public const FORMAT = 1;

    public const KIND = 'year-package';

    /** Every package has these, at its top */
    public const REQUIRED = ['index.html', 'README.txt', 'manifest.json', 'SHA256SUMS', 'year.sqlite', 'register.csv'];

    /** The formats this application reads; a package of another is refused with a message, never guessed */
    public const READS = [1];

    public static function directory(): string
    {
        return resource_path('archive-format/'.self::FORMAT);
    }

    public static function schemaSql(): string
    {
        return (string) file_get_contents(self::directory().'/year.sql');
    }

    /** @return array<string, mixed> */
    public static function manifestSchema(): array
    {
        return json_decode((string) file_get_contents(self::directory().'/manifest.schema.json'), true, 64, JSON_THROW_ON_ERROR);
    }

    /**
     * How text is compared and searched, the same in every reader of a package (ΘΗΣΕΑΣ's TagList::fold, the package's
     * own index.html): Unicode NFD, the combining marks removed, lower case, final ς as σ.
     */
    public static function fold(string $text): string
    {
        $text = \Normalizer::normalize($text, \Normalizer::FORM_D) ?: $text;
        $text = preg_replace('~\p{Mn}+~u', '', $text) ?? $text;

        return str_replace('ς', 'σ', mb_strtolower($text, 'UTF-8'));
    }
}
