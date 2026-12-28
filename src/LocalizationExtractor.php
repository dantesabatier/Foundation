<?php

declare(strict_types=1);

namespace Sabatier\Foundation;

use Exception;
use Locale;

/**
 * Extracts the `localized_string()` calls from a bundle's source tree into
 * gettext catalogs. For each language it writes `Resources/<lang>/LC_MESSAGES/
 * Localizable.po` (via `xgettext`) and compiles it to `.mo` (via `msgfmt`).
 *
 * The extractor is agnostic about which bundle it operates on: it reads the
 * `src` and writes the `Resources` of whatever bundle is handed to it, so the
 * same code serves every framework and every generated project.
 */
final readonly class LocalizationExtractor
{
    /**
     * @param Bundle $bundle The bundle whose `src` is scanned and whose `Resources` receive the catalogs.
     * @param ArrayClass<string> $languages The language codes to extract (e.g. "en", "es").
     * @param ArrayClass<string> $excludedFilenames Base filenames (without extension) to skip.
     */
    public function __construct(private Bundle $bundle, private ArrayClass $languages, private ArrayClass $excludedFilenames = new ArrayClass())
    {
    }

    /**
     * Runs the extraction for every configured language.
     *
     * @return LocalizationExtraction What each catalog gained and still lacks, and the files that could not be read in full.
     * @throws Exception
     */
    public function extract(): LocalizationExtraction
    {
        $fileManager = FileManager::default();
        $source = $this->bundle->bundleURL->appendingPathComponent("src");
        $enumerator = $fileManager->enumerator($source) ?? fatal_error("Could not create enumerator for $source");
        /** @var ArrayClass<string> $filenames */
        $filenames = new ArrayClass();
        foreach ($enumerator as $url) {
            if ($url->pathExtension !== "php") {
                continue;
            }
            if ($this->excludedFilenames->containsElement($fileManager->displayName($url->path))) {
                continue;
            }
            $filenames->append($url->path);
        }
        $listFile = $fileManager->temporaryDirectory->appendingPathComponent("php_files_{$this->bundle->bundleIdentifier}")->appendingPathExtension("txt")->path;
        $fileManager->createFile($listFile, $filenames->join(PHP_EOL));
        $resourceURL = $this->bundle->bundleURL->appendingPathComponent("Resources");
        /** @var ArrayClass<LocalizationCatalog> $catalogs */
        $catalogs = new ArrayClass();
        /** @var ArrayClass<string> $warnings */
        $warnings = new ArrayClass();
        foreach ($this->languages as $language) {
            $directory = $resourceURL->appendingPathComponent($language)->appendingPathComponent("LC_MESSAGES");
            if (!$fileManager->fileExists($directory->path)) {
                $fileManager->createDirectory($directory, true, new Dictionary([FileAttributeKey::posixPermissions => 0777]));
            }
            $messages = $directory->appendingPathComponent("Localizable");
            $pot = $messages->appendingPathExtension("po")->path;
            if (!$fileManager->fileExists($pot)) {
                $fileManager->createFile($pot, "");
            }
            $this->declareEncoding($pot);
            $previous = $this->translations($pot);
            $potOutput = [];
            exec(sprintf("xgettext --keyword=localized_string -d Localizable --from-code=UTF-8 --no-location --no-wrap -j --files-from=%s -o %s 2>&1", escapeshellarg($listFile), escapeshellarg($pot)), $potOutput, $potStatus);
            $warnings = new ArrayClass($potOutput);
            $warnings->forEach(fn(string $warning): bool => error_log($warning));
            $potStatus === 0 ?: fatal_error("xgettext failed with status $potStatus");
            $this->declareEncoding($pot);
            $mo = $messages->appendingPathExtension("mo")->path;
            exec(sprintf("msgfmt %s -o %s", escapeshellarg($pot), escapeshellarg($mo)), $moOutput, $moStatus);
            $moStatus === 0 ?: fatal_error("msgfmt failed with status $moStatus");
            $translations = $this->translations($pot);
            $added = $translations->filter(fn(string $translation, string $string): bool => !$previous->offsetExists($string));
            $untranslated = $translations->filter(fn(string $translation): bool => $translation === "" && !$this->isDevelopmentLanguage($language));
            $catalogs->append(new LocalizationCatalog($language, $added->keys, $untranslated->keys));
        }
        // Every language reads the same sources, so the warnings of the last one are those of all. Only the location is matched, because gettext translates the rest of the line.
        $truncated = $filenames->filter(fn(string $filename): bool => $warnings->contains(fn(string $warning): bool => preg_match("/^" . preg_quote($filename, "/") . ":\\d+:/", $warning) === 1) && str_contains((string)$fileManager->contents($filename), "localized_string("));
        return new LocalizationExtraction($catalogs, $truncated->map(fn(string $filename): string => "src" . (rtrim($source->path, "/")
                |> strlen(...)
                |> (fn(int $x): string => substr($filename, $x)))));
    }

    // xgettext leaves the placeholder CHARSET in the header of a catalog whose strings are all ASCII, and refuses to read that catalog once a translation is not.
    /**
     * @throws Exception
     */
    private function declareEncoding(string $path): void
    {
        $contents = (string)FileManager::default()->contents($path);
        if (str_contains($contents, "; charset=CHARSET\\n")) {
            FileManager::default()->createFile($path, str_replace("; charset=CHARSET\\n", "; charset=UTF-8\\n", $contents));
        }
    }

    private function isDevelopmentLanguage(string $language): bool
    {
        $development = $this->bundle->developmentLocalization;
        return $development === $language || $development === Locale::getDisplayLanguage($language, "en");
    }

    /**
     * @return Dictionary<string>
     */
    private function translations(string $path): Dictionary
    {
        $literals = '((?:"(?:[^"\\\\]++|\\\\.)*+"\s*+)+)';
        preg_match_all("/^msgid $literals(?:^msgid_plural $literals)?^msgstr(?:\[0])? $literals/m", (string)FileManager::default()->contents($path), $matches, PREG_SET_ORDER);
        /** @var Dictionary<string> $translations */
        $translations = new Dictionary();
        foreach ($matches as $match) {
            $string = $this->text($match[1]);
            // The entry without a string is the header of the catalog.
            if ($string !== "") {
                $translations[$string] = $this->text($match[3]);
            }
        }
        return $translations;
    }

    private function text(string $literals): string
    {
        preg_match_all('/"((?:[^"\\\\]++|\\\\.)*+)"/', $literals, $matches);
        return stripcslashes(implode("", $matches[1]));
    }
}
