<?php

declare(strict_types=1);

namespace Sabatier\Foundation;

/** What an extraction left in the gettext catalog of one language. */
final readonly class LocalizationCatalog
{
    /**
     * @param string $language The language code of the catalog.
     * @param ArrayClass<string> $added The strings the extraction added to it.
     * @param ArrayClass<string> $untranslated Every string it holds without a translation. Always empty in the bundle's development language, where the string itself is what the reader sees.
     */
    public function __construct(public string $language, public ArrayClass $added, public ArrayClass $untranslated)
    {
    }
}
