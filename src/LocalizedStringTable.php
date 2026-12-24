<?php

declare(strict_types=1);

namespace Sabatier\Foundation;

/**
 * The `gettext` extension takes the language from the environment the process started with, which on Windows PHP cannot change and on Linux needs a `setlocale()` that every thread of the server shares, so it cannot follow `Locale::getDefault()`.
 *
 * @internal
 */
final class LocalizedStringTable
{
    private const string LittleEndianSignature = "\xde\x12\x04\x95";
    private const string BigEndianSignature = "\x95\x04\x12\xde";
    private const int HeaderLength = 28;

    /** @var Dictionary<string> */
    public Dictionary $strings {
        get => $this->strings ??= $this->parse((string)FileManager::default()->contents($this->url->path));
    }

    /**
     * @param URL $url The `.mo` file. One that does not exist, or is not a catalog, has no translations.
     */
    public function __construct(private readonly URL $url)
    {
    }

    /**
     * @return Dictionary<string>
     */
    private function parse(string $contents): Dictionary
    {
        /** @var Dictionary<string> $strings */
        $strings = new Dictionary();
        $format = match (substr($contents, 0, 4)) {
            self::LittleEndianSignature => "V",
            self::BigEndianSignature => "N",
            default => null,
        };
        if ($format === null || strlen($contents) < self::HeaderLength) {
            return $strings;
        }
        /** @var array{count: int, originals: int, translations: int} $header */
        $header = unpack("{$format}count/{$format}originals/{$format}translations", $contents, 8);
        for ($index = 0; $index < $header["count"]; $index++) {
            $original = $this->entry($contents, $format, $header["originals"] + $index * 8);
            if ($original !== "") {
                $strings[$original] = $this->entry($contents, $format, $header["translations"] + $index * 8);
            }
        }
        return $strings;
    }

    // An entry with plural forms holds them one after another, separated by a null byte: the first is the one a lookup without a number wants.
    private function entry(string $contents, string $format, int $position): string
    {
        if (strlen($contents) < $position + 8) {
            return "";
        }
        /** @var array{length: int, offset: int} $descriptor */
        $descriptor = unpack("{$format}length/{$format}offset", $contents, $position);
        return explode("\0", substr($contents, $descriptor["offset"], $descriptor["length"]), 2)[0];
    }
}
