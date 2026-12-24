<?php

declare(strict_types=1);

namespace Sabatier\Foundation;

/** The outcome of running a {@see LocalizationExtractor}. */
final readonly class LocalizationExtraction
{
    /**
     * @param ArrayClass<LocalizationCatalog> $catalogs One per language extracted, in the order they were requested.
     * @param ArrayClass<string> $truncatedFiles The files that call `localized_string()` and that `xgettext` could not read in full, as paths relative to the bundle. Some of their strings may be missing from every catalog.
     */
    public function __construct(public ArrayClass $catalogs, public ArrayClass $truncatedFiles)
    {
    }
}
