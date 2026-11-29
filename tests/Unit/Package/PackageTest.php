<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code, language files and media,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Module\Qlcontent\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/mod_qlcontent.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'mod_qlcontent.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $file, string $tag = 'en-GB'): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsASiteModuleWithServiceProvider(): void
    {
        $xml = self::manifest();

        $this->assertSame('module', (string) $xml['type']);
        $this->assertSame('site', (string) $xml['client']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Module\Qlcontent', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@module="mod_qlcontent"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Dispatcher/Dispatcher.php');
    }

    public function testServiceProviderNamespacesMatchManifest(): void
    {
        $provider = file_get_contents(self::ROOT . '/services/provider.php');
        $namespace = str_replace('\\', '\\\\', (string) self::manifest()->namespace);

        $this->assertStringContainsString("new ModuleDispatcherFactory('\\\\$namespace')", $provider);
    }

    public function testFilesAndFoldersListedInManifestExist(): void
    {
        $xml = self::manifest();
        $entries = [];
        foreach ($xml->files->children() as $node) {
            $entries[] = (string) $node;
        }

        $this->assertSame(array_unique($entries), $entries, 'duplicate entries in <files>');
        foreach ($entries as $entry) {
            $this->assertFileExists(self::ROOT . '/' . $entry);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
    }

    public function testAllManifestLanguageKeysAreTranslated(): void
    {
        $xml = file_get_contents(self::ROOT . '/mod_qlcontent.xml');
        preg_match_all('/\bMOD_QLCONTENT_[A-Z0-9_-]+/', $xml, $matches);

        foreach (['en-GB', 'de-DE'] as $tag) {
            $strings = self::ini('mod_qlcontent.ini', $tag) + self::ini('mod_qlcontent.sys.ini', $tag);
            $missing = array_diff(array_unique($matches[0]), array_keys($strings));
            $this->assertSame([], array_values($missing), "language keys used in the manifest but not translated in $tag");
        }
    }

    public function testLanguagesHaveTheSameKeys(): void
    {
        $this->assertSame(array_keys(self::ini('mod_qlcontent.ini')), array_keys(self::ini('mod_qlcontent.ini', 'de-DE')));
        $this->assertSame(array_keys(self::ini('mod_qlcontent.sys.ini')), array_keys(self::ini('mod_qlcontent.sys.ini', 'de-DE')));
        $this->assertArrayHasKey('MOD_QLCONTENT_XML_DESCRIPTION', self::ini('mod_qlcontent.sys.ini'));
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/mod_qlcontent.xml');
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertStringContainsString("v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
        $this->assertDoesNotMatchRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '5.4.0');
        $this->assertSame('8.3', (string) $update->update->php_minimum);
    }

    public function testLegacyEntryFilesAreGone(): void
    {
        $this->assertFileDoesNotExist(self::ROOT . '/mod_qlcontent.php');
        $this->assertDirectoryDoesNotExist(self::ROOT . '/php');
        $this->assertFileDoesNotExist(self::ROOT . '/helper.php');
    }

    public function testUpdateServerElementMatchesTheInstalledModule(): void
    {
        // Joomla matches updates by element; for modules that is "mod_<name>", not "<name>"
        $update = simplexml_load_file(self::ROOT . '/_jupdate/mod_qlcontent.xml');

        $this->assertSame('mod_qlcontent', (string) $update->update->element);
        $this->assertStringContainsString('hoochicken/mod_qlcontent/master/_jupdate/mod_qlcontent.xml', (string) self::manifest()->updateservers->server);
    }

    public function testEveryParamHasAGetterInTheParameterBag(): void
    {
        $fields = self::manifest()->xpath('//fieldset[@name!="advanced"]/field[@type!="note" and @type!="spacer"]/@name');
        $class = new \ReflectionClass(\Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag::class);

        foreach ($fields as $name) {
            // art_position1 -> getArtPosition1
            $getter = 'get' . str_replace('_', '', ucwords((string) $name, '_'));
            $this->assertTrue($class->hasMethod($getter), "ParameterBag::$getter() missing");
        }
    }

    public function testParamNamesOf10xAreKept(): void
    {
        // renaming a param loses the settings of every site on update
        $names = array_values(array_unique(array_map('strval', self::manifest()->xpath('//fieldset[@name!="advanced"]/field/@name'))));

        $this->assertSame([
            'todo',
            'articleid',
            'categoryid',
            'tags',
            'default_use',
            'languageFilter',
            'displayempty',
            'showCaption',
            'dateformat',
            'titletag',
            'art_position1',
            'art_position2',
            'art_position3',
            'art_position4',
            'art_position5',
            'art_position6',
            'art_position7',
            'art_position8',
            'art_position9',
            'art_position10',
            'art_position11',
            'art_position12',
            'art_position13',
            'art_position14',
            'art_position15',
            'art_position16',
            'art_position17',
            'link_titles',
            'readmoretext',
            'readmoredisplay',
            'readmoreClass',
            'dots',
            'prepareContent',
            'showBackButton',
            'state',
            'featured',
            'count',
            'ordering',
            'orderingdirection',
            'itemsClass',
            'itemClass',
            'cutintrotext',
            'cutintrotextunit',
            'striptags',
            'default_art_position1',
            'default_art_position2',
            'default_art_position3',
            'default_art_position4',
            'default_art_position5',
            'default_art_position6',
            'default_art_position7',
            'default_art_position8',
            'default_art_position9',
            'default_art_position10',
            'default_art_position11',
            'default_art_position12',
            'default_art_position13',
            'default_art_position14',
            'default_art_position15',
            'default_art_position16',
            'default_art_position17',
            'cat_position1',
            'cat_position2',
            'cat_position3',
            'cat_position4',
            'cat_position5',
            'cat_position6',
            'cat_position7',
            'cat_position8',
            'link_category',
            'statecategory',
            'countcategory',
            'cattitletag',
            'orderingcategory',
            'orderingcategorydirection',
            'catcutintrotext',
            'catcutintrotextunit',
            'catstriptags',
            'default_cat_position1',
            'default_cat_position2',
            'default_cat_position3',
            'default_cat_position4',
            'default_cat_position5',
            'default_cat_position6',
            'default_cat_position7',
            'default_cat_position8',
            'boolEmptyMessage',
            'strEmptyMessage',
            'strMessageClass',
            'pagination',
            'pagination_limit',
            'pagination_boxposition',
            'pagination_resultposition',
            'pagination_pagesposition',
            'showposition',
            'showlabels',
            'checkToken',
        ], $names);
    }

    public function testNoDuplicateParams(): void
    {
        $names = array_map('strval', self::manifest()->xpath('//fields[@name="params"]//field/@name'));

        $this->assertSame(array_values(array_unique($names)), $names);
    }

    public function testFieldClassesComeFromTheModuleNamespace(): void
    {
        $this->assertSame('Hoochicken\\Module\\Qlcontent\\Site\\Field', (string) self::manifest()->config->fields['addfieldprefix']);
        $this->assertSame([], self::manifest()->xpath('//*[@addfieldpath]'));
        $this->assertSame([], self::manifest()->xpath('//field[@class="btn-group"]'));
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $relative = substr($path, \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$path];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
