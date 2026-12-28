<?php

declare(strict_types=1);

namespace Sabatier\Foundation\Tests;

use Exception;
use Override;
use PHPUnit\Framework\TestCase;
use Sabatier\Foundation\ArrayClass;
use Sabatier\Foundation\Bundle;
use Sabatier\Foundation\FileManager;
use Sabatier\Foundation\LocalizationCatalog;
use Sabatier\Foundation\LocalizationExtractor;
use Sabatier\Foundation\URL;

final class LocalizationExtractorTest extends TestCase
{
    private string $root;

    #[Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "Foundation Localization Extractor " . (int)getmypid();
        mkdir($this->root . DIRECTORY_SEPARATOR . "src", 0777, true);
        file_put_contents($this->root . DIRECTORY_SEPARATOR . "Info.plist", <<<PLIST
<?xml version="1.0" encoding="UTF-8"?>
<plist>
<dict>
    <key>CFBundleIdentifier</key>
    <string>com.example.localization-tests</string>
    <key>CFBundleDevelopmentRegion</key>
    <string>English</string>
</dict>
</plist>
PLIST);
        file_put_contents($this->root . DIRECTORY_SEPARATOR . "src" . DIRECTORY_SEPARATOR . "Included.php", '<?php localized_string("Included message");');
        file_put_contents($this->root . DIRECTORY_SEPARATOR . "src" . DIRECTORY_SEPARATOR . "Excluded.php", '<?php localized_string("Excluded message");');
        file_put_contents($this->root . DIRECTORY_SEPARATOR . "src" . DIRECTORY_SEPARATOR . "Almostphp", '<?php localized_string("Wrong extension");');
    }

    /** @throws Exception */
    #[Override]
    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $this->assertTrue(FileManager::default()->removeItem(URL::fileURL($this->root)));
        }
    }

    /** @throws Exception */
    public function testExtractWritesCatalogsForIncludedPHPFiles(): void
    {
        $this->requireGettext();
        $bundle = Bundle::bundleWithPath($this->root);
        $extractor = new LocalizationExtractor($bundle, new ArrayClass(["en"]), new ArrayClass(["Excluded"]));

        $extractor->extract();

        $messages = $this->root . DIRECTORY_SEPARATOR . "Resources" . DIRECTORY_SEPARATOR . "en" . DIRECTORY_SEPARATOR . "LC_MESSAGES" . DIRECTORY_SEPARATOR . "Localizable";
        $catalog = file_get_contents($messages . ".po");
        $this->assertIsString($catalog);
        $this->assertStringContainsString("Included message", $catalog);
        $this->assertStringNotContainsString("Excluded message", $catalog);
        $this->assertStringNotContainsString("Wrong extension", $catalog);
        $this->assertFileExists($messages . ".mo");
        $this->assertGreaterThan(0, filesize($messages . ".mo"));
    }

    /** @throws Exception */
    public function testExtractReportsWhatEachCatalogGainedAndStillLacks(): void
    {
        $this->requireGettext();
        $this->write("Included.php", '<?php localized_string("Included message"); localized_string("Added to \"%s\""); localized_string("404");');
        $this->write("Excluded.php", "<?php");
        $catalog = $this->root . DIRECTORY_SEPARATOR . "Resources" . DIRECTORY_SEPARATOR . "es" . DIRECTORY_SEPARATOR . "LC_MESSAGES" . DIRECTORY_SEPARATOR . "Localizable.po";
        mkdir(dirname($catalog), 0777, true);
        file_put_contents($catalog, <<<'PO'
msgid ""
msgstr "Content-Type: text/plain; charset=UTF-8\n"

msgid "Included message"
msgstr ""
"Mensaje "
"incluido"

msgid "Known"
msgstr ""

PO);

        $extraction = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["en", "es"]))->extract();

        $this->assertSame(["en", "es"], $extraction->catalogs->map(fn(LocalizationCatalog $catalog): string => $catalog->language)->array);
        $spanish = $extraction->catalogs[1];
        $this->assertInstanceOf(LocalizationCatalog::class, $spanish);
        $this->assertEqualsCanonicalizing(["Added to \"%s\"", "404"], $spanish->added->array);
        $this->assertContains("404", $spanish->added->array);
        $this->assertEqualsCanonicalizing(["Known", "Added to \"%s\"", "404"], $spanish->untranslated->array);
        $this->assertTrue($extraction->truncatedFiles->isEmpty);
    }

    /** @throws Exception */
    public function testExtractRecognizesExistingPluralCatalogEntries(): void
    {
        $this->requireGettext();
        $catalog = $this->root . DIRECTORY_SEPARATOR . "Resources" . DIRECTORY_SEPARATOR . "es" . DIRECTORY_SEPARATOR . "LC_MESSAGES" . DIRECTORY_SEPARATOR . "Localizable.po";
        mkdir(dirname($catalog), 0777, true);
        file_put_contents($catalog, <<<'PO'
msgid ""
msgstr ""
"Content-Type: text/plain; charset=UTF-8\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"

msgid "Existing item"
msgid_plural "Existing items"
msgstr[0] "Artículo existente"
msgstr[1] "Artículos existentes"
PO);

        $extraction = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["es"]))->extract();

        $catalog = $extraction->catalogs->first;
        $this->assertInstanceOf(LocalizationCatalog::class, $catalog);
        $this->assertNotContains("Existing item", $catalog->added->array);
    }

    /** @throws Exception */
    public function testExtractAddsNothingTheSecondTime(): void
    {
        $this->requireGettext();
        $extractor = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["es"]));
        $extractor->extract();
        $catalog = $extractor->extract()->catalogs->first;
        $this->assertInstanceOf(LocalizationCatalog::class, $catalog);
        $this->assertTrue($catalog->added->isEmpty);
        $this->assertSame(2, $catalog->untranslated->count);
    }

    /** @throws Exception */
    public function testATranslationWithAccentsSurvivesTheNextExtraction(): void
    {
        $this->requireGettext();
        // xgettext declares UTF-8 by itself when the path of a source has a space, which would hide the placeholder.
        $root = str_replace(" ", "-", $this->root);
        rename($this->root, $root);
        $this->root = $root;
        $extractor = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["es"]));
        $extractor->extract();
        $path = $this->root . DIRECTORY_SEPARATOR . "Resources" . DIRECTORY_SEPARATOR . "es" . DIRECTORY_SEPARATOR . "LC_MESSAGES" . DIRECTORY_SEPARATOR . "Localizable.po";
        $created = (string)file_get_contents($path);
        $this->assertStringContainsString("charset=UTF-8", $created);
        $translated = str_replace("msgid \"Included message\"\nmsgstr \"\"", "msgid \"Included message\"\nmsgstr \"Aquí está\"", str_replace("\r\n", "\n", $created));
        // What earlier versions left behind: a catalog that never declared its encoding.
        file_put_contents($path, str_replace("charset=UTF-8", "charset=CHARSET", $translated));

        $catalog = $extractor->extract()->catalogs->first;

        $this->assertInstanceOf(LocalizationCatalog::class, $catalog);
        $this->assertSame(["Excluded message"], $catalog->untranslated->array);
        $this->assertStringContainsString("Aquí está", (string)file_get_contents($path));
        $this->assertStringContainsString("Aquí está", (string)file_get_contents(substr($path, 0, -2) . "mo"));
    }

    /** @throws Exception */
    public function testTheDevelopmentLanguageLacksNoTranslation(): void
    {
        $this->requireGettext();
        $catalog = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["en"]))->extract()->catalogs->first;
        $this->assertInstanceOf(LocalizationCatalog::class, $catalog);
        $this->assertSame(2, $catalog->added->count);
        $this->assertTrue($catalog->untranslated->isEmpty);
    }

    /** @throws Exception */
    public function testExtractNamesTheFilesItCouldNotReadInFullWhenTheyHoldStrings(): void
    {
        $this->requireGettext();
        $interpolation = '$date = strtotime("{$this->order->date->format("Y-m-d")} 23:59:59");';
        $this->write("Truncated.php", "<?php $interpolation localized_string(\"After the interpolation\");");
        $this->write("Harmless.php", "<?php $interpolation");
        $log = $this->root . DIRECTORY_SEPARATOR . "errors.log";
        $previous = (string)ini_set("error_log", $log);
        try {
            $extraction = new LocalizationExtractor(Bundle::bundleWithPath($this->root), new ArrayClass(["en", "es"]))->extract();
        } finally {
            ini_set("error_log", $previous);
        }
        $this->assertSame(["src/Truncated.php"], $extraction->truncatedFiles->array);
        $this->assertStringContainsString("Harmless.php", (string)file_get_contents($log));
    }

    private function write(string $filename, string $contents): void
    {
        file_put_contents($this->root . DIRECTORY_SEPARATOR . "src" . DIRECTORY_SEPARATOR . $filename, $contents);
    }

    private function requireGettext(): void
    {
        exec("xgettext --version", $xgettextOutput, $xgettextStatus);
        exec("msgfmt --version", $msgfmtOutput, $msgfmtStatus);
        if ($xgettextStatus !== 0 || $msgfmtStatus !== 0) {
            $this->markTestSkipped("gettext command-line tools are unavailable");
        }
    }
}
