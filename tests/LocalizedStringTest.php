<?php

declare(strict_types=1);

namespace Sabatier\Foundation\Tests;

use Closure;
use Exception;
use Locale;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sabatier\Foundation\Bundle;
use Sabatier\Foundation\Dictionary;
use Sabatier\Foundation\FileManager;
use Sabatier\Foundation\Networking\HTTPStatusCode;
use Sabatier\Foundation\Networking\HTTPURLResponse;
use Sabatier\Foundation\URL;
use Sabatier\Foundation\UUID;

/**
 * Tests for localized_string() and Bundle::localizedString().
 *
 * Regression guards:
 *  - the language must follow Locale::getDefault(); the gettext extension took it from the environment the process started with, so an application set to Spanish still answered in English. Reading the catalogs directly is what makes it independent of the server;
 *  - a file in any folder of `src` must get the catalog of its own project; only files directly in `src` were recognized, and the rest got the catalog of the first framework found;
 *  - an empty string must stay empty; gettext answers it with the header of the catalog.
 */
final class LocalizedStringTest extends TestCase
{
    private URL $bundleURL;
    private string $locale;

    /** @throws Exception */
    #[Override]
    protected function setUp(): void
    {
        $this->locale = Locale::getDefault();
        $this->bundleURL = FileManager::default()->temporaryDirectory->appendingPathComponent("foundation-localized-string-" . new UUID()->uuidString);
        $this->writeCatalog("es", new Dictionary(["Good morning" => "Buenos días", "Not found" => "Eso no está en la aplicación"]));
    }

    /** @throws Exception */
    #[Override]
    protected function tearDown(): void
    {
        Locale::setDefault($this->locale);
        FileManager::default()->removeItem($this->bundleURL);
    }

    /** @throws Exception */
    #[DataProvider("callers")]
    public function testAStringComesFromTheCatalogOfTheProjectThatAsksForIt(string $path): void
    {
        Locale::setDefault("es_MX");
        $this->assertSame("Buenos días", $this->localizer($path)("Good morning"));
    }

    /** @return array<string, array{string}> */
    public static function callers(): array
    {
        return [
            "in src" => ["src/Greeter.php"],
            "in a folder of src" => ["src/Domain/Greeting/Greeter.php"],
        ];
    }

    /** @throws Exception */
    public function testTheLanguageIsTheDefaultLocaleAtTheTimeOfTheCall(): void
    {
        $localize = $this->localizer("src/Greeter.php");
        Locale::setDefault("en_US");
        $this->assertSame("Good morning", $localize("Good morning"));
        Locale::setDefault("es_MX");
        $this->assertSame("Buenos días", $localize("Good morning"));
        Locale::setDefault("fr_FR");
        $this->assertSame("Good morning", $localize("Good morning"));
    }

    /** @throws Exception */
    public function testARegionalCatalogIsPreferredAndCompletedByItsLanguage(): void
    {
        $this->writeCatalog("es_MX", new Dictionary(["Good morning" => "Qué tal"]));
        Locale::setDefault("es_MX");
        $localize = $this->localizer("src/Greeter.php");
        $this->assertSame("Qué tal", $localize("Good morning"));
        $this->assertSame("Eso no está en la aplicación", $localize("Not found"));
    }

    /** @throws Exception */
    public function testAStringWithoutTranslationIsReturnedAsItIs(): void
    {
        Locale::setDefault("es_MX");
        $this->assertSame("Good night", $this->localizer("src/Greeter.php")("Good night"));
        $this->assertSame("", $this->localizer("src/Greeter.php")(""));
    }

    /** @throws Exception */
    public function testAFrameworkKeepsItsOwnTranslationBesideTheOneOfTheApplication(): void
    {
        Locale::setDefault("es_MX");
        $this->assertSame("Eso no está en la aplicación", $this->localizer("src/Greeter.php")("Not found"));
        $this->assertSame("No encontrado", HTTPURLResponse::localizedString(HTTPStatusCode::notFound));
        Locale::setDefault("en_US");
        $this->assertSame("Not found", HTTPURLResponse::localizedString(HTTPStatusCode::notFound));
    }

    /** @throws Exception */
    public function testABundleTranslatesFromItsOwnTables(): void
    {
        $this->writeCatalog("es", new Dictionary(["Good morning" => "Buen día"]), "Greetings");
        Locale::setDefault("es_MX");
        $bundle = Bundle::bundleWithURL($this->bundleURL);
        $this->assertSame("Buenos días", $bundle->localizedString("Good morning"));
        $this->assertSame("Buen día", $bundle->localizedString("Good morning", null, "Greetings"));
        $this->assertSame("Buenos días", $bundle->localizedString("Good morning", null, ""));
        $this->assertSame("No encontrado", Bundle::bundleForClass(Bundle::class)->localizedString("Not found"));
        $this->assertSame("Eso no está en la aplicación", $bundle->localizedString("Not found"));
    }

    /** @throws Exception */
    public function testAFirstClassCallableKeepsTheCatalogOfItsProject(): void
    {
        Locale::setDefault("es_MX");
        $this->assertSame("Buenos días", $this->localizer("src/Greeter.php", "fn(string \$string): string => \$string |> localized_string(...)")("Good morning"));
    }

    /** @throws Exception */
    public function testACatalogThatIsNotOneTranslatesNothing(): void
    {
        FileManager::default()->createFile($this->catalogURL("es", "Localizable")->path, "not a catalog");
        Locale::setDefault("es_MX");
        $this->assertSame("Good morning", $this->localizer("src/Greeter.php")("Good morning"));
    }

    /**
     * @return Closure(string): string
     * @throws Exception
     */
    private function localizer(string $path, string $closure = "fn(string \$string): string => localized_string(\$string)"): Closure
    {
        $url = $this->bundleURL->appendingPathComponent($path);
        FileManager::default()->createDirectory($url->deletingLastPathComponent(), true);
        FileManager::default()->createFile($url->path, "<?php\n\nuse function Sabatier\\Foundation\\localized_string;\n\nreturn $closure;\n");
        /** @var Closure(string): string $localizer */
        $localizer = require $url->path;
        return $localizer;
    }

    /**
     * @param Dictionary<string> $translations
     * @throws Exception
     */
    private function writeCatalog(string $language, Dictionary $translations, string $table = "Localizable"): void
    {
        $count = $translations->count;
        $offset = 28 + $count * 16;
        $strings = "";
        $descriptors = "";
        foreach ([$translations->keys, $translations->values] as $column) {
            foreach ($column as $string) {
                $descriptors .= pack("VV", strlen($string), $offset + strlen($strings));
                $strings .= "$string\0";
            }
        }
        $url = $this->catalogURL($language, $table);
        FileManager::default()->createDirectory($url->deletingLastPathComponent(), true);
        FileManager::default()->createFile($url->path, pack("V7", 0x950412de, 0, $count, 28, 28 + $count * 8, 0, 0) . $descriptors . $strings);
    }

    private function catalogURL(string $language, string $table): URL
    {
        return $this->bundleURL->appendingPathComponent("Resources")->appendingPathComponent($language)->appendingPathComponent("LC_MESSAGES")->appendingPathComponent($table)->appendingPathExtension("mo");
    }
}
