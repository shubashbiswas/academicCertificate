<?php

/**
 * @file tests/Locale/LocaleValidationTest.php
 *
 * Test suite for plugin localization files (OJS 3.5 LTS PO format).
 * Validates locale directory names, PO structure, completeness, and encoding.
 */

namespace APP\plugins\generic\academicCertificate\tests\Locale;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class LocaleValidationTest extends PHPUnitTestCase {

    private $baseDir;
    private $localeDir;
    private $referenceLocale = 'en';
    private $supportedLocales = [
        'ar', 'bg', 'ca', 'cs', 'de', 'el', 'en', 'es', 'fa', 'fi',
        'fr', 'he', 'hr', 'hu', 'id', 'it', 'ja', 'ko', 'lt', 'nb_NO',
        'nl', 'pl', 'pt_BR', 'ro', 'ru', 'sk', 'sl', 'sv', 'tr', 'uk',
        'zh_Hans',
    ];

    protected function setUp(): void {
        parent::setUp();
        $this->baseDir = dirname(dirname(__DIR__));
        $this->localeDir = $this->baseDir . '/locale';
    }

    /**
     * Parse a gettext .po file into an associative array of msgid => msgstr.
     */
    private function parsePoFile(string $file): array {
        $lines = file($file);
        $entries = [];
        $id = null;
        $str = null;
        $mode = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^msgid\s+"(.*)"$/', $line, $m)) {
                if ($id !== null && $id !== '') {
                    $entries[$id] = $str;
                }
                $id = stripcslashes($m[1]);
                $str = '';
                $mode = 'id';
            } elseif (preg_match('/^msgstr\s+"(.*)"$/', $line, $m)) {
                $str = stripcslashes($m[1]);
                $mode = 'str';
            } elseif (preg_match('/^"(.*)"$/', $line, $m)) {
                if ($mode === 'id') {
                    $id .= stripcslashes($m[1]);
                } elseif ($mode === 'str') {
                    $str .= stripcslashes($m[1]);
                }
            }
        }
        if ($id !== null && $id !== '') {
            $entries[$id] = $str;
        }

        return $entries;
    }

    /**
     * Test that OJS 3.5 LTS locale directories exist and no legacy XML files remain
     */
    public function testLocaleDirectoriesExist(): void {
        $this->assertDirectoryExists($this->localeDir, 'Locale directory should exist');

        foreach ($this->supportedLocales as $locale) {
            $localeDirectory = $this->localeDir . '/' . $locale;
            $this->assertDirectoryExists(
                $localeDirectory,
                "Locale directory for {$locale} should exist"
            );
            $this->assertFileDoesNotExist(
                $localeDirectory . '/locale.xml',
                "Legacy OJS 3.3 locale.xml should not exist for {$locale}"
            );
        }
    }

    /**
     * Test that locale.po files exist and are readable
     */
    public function testLocaleFilesExist(): void {
        foreach ($this->supportedLocales as $locale) {
            $localeFile = $this->localeDir . '/' . $locale . '/locale.po';
            $this->assertFileExists(
                $localeFile,
                "PO locale file for {$locale} should exist"
            );
            $this->assertFileIsReadable(
                $localeFile,
                "PO locale file for {$locale} should be readable"
            );
        }
    }

    /**
     * Test that all PO files have valid UTF-8 encoding and PO headers
     */
    public function testLocaleFilesHaveValidUTF8AndHeader(): void {
        foreach ($this->supportedLocales as $locale) {
            $localeFile = $this->localeDir . '/' . $locale . '/locale.po';
            $content = file_get_contents($localeFile);

            $hasBOM = substr($content, 0, 3) === "\xEF\xBB\xBF";
            $this->assertFalse(
                $hasBOM,
                "Locale file for {$locale} should not have UTF-8 BOM"
            );

            $this->assertStringContainsString(
                'Content-Type: text/plain; charset=UTF-8',
                $content,
                "Locale file for {$locale} should declare UTF-8 Content-Type"
            );

            $this->assertStringContainsString(
                '"Language: ' . $locale . '\n"',
                $content,
                "Locale file for {$locale} should declare Language: {$locale}"
            );

            $this->assertTrue(
                mb_check_encoding($content, 'UTF-8'),
                "Locale file for {$locale} should contain valid UTF-8"
            );
        }
    }

    /**
     * Test that all locales have the exact same message keys as English reference
     */
    public function testLocaleCompletenessAgainstReference(): void {
        $referenceEntries = $this->parsePoFile($this->localeDir . '/' . $this->referenceLocale . '/locale.po');
        $referenceKeys = array_keys($referenceEntries);

        $this->assertGreaterThan(
            150,
            count($referenceKeys),
            'Reference locale should contain all v1.8.0 message keys'
        );

        foreach ($this->supportedLocales as $locale) {
            if ($locale === $this->referenceLocale) {
                continue;
            }

            $localeEntries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');
            $localeKeys = array_keys($localeEntries);

            $missingKeys = array_diff($referenceKeys, $localeKeys);
            $this->assertEmpty(
                $missingKeys,
                "Locale {$locale} is missing keys: " . implode(', ', array_slice($missingKeys, 0, 10))
            );

            $extraKeys = array_diff($localeKeys, $referenceKeys);
            $this->assertEmpty(
                $extraKeys,
                "Locale {$locale} has extra keys: " . implode(', ', array_slice($extraKeys, 0, 10))
            );
        }
    }

    /**
     * Test that message keys follow plugin naming convention
     */
    public function testMessageKeysFollowNamingConvention(): void {
        foreach ($this->supportedLocales as $locale) {
            $entries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');

            foreach ($entries as $key => $text) {
                $this->assertStringStartsWith(
                    'plugins.generic.academicCertificate.',
                    $key,
                    "Message key '{$key}' in {$locale} should start with plugin prefix"
                );

                $this->assertMatchesRegularExpression(
                    '/^[a-z][a-zA-Z0-9.]*$/',
                    str_replace('plugins.generic.academicCertificate.', '', $key),
                    "Message key '{$key}' in {$locale} should follow naming convention"
                );
            }
        }
    }

    /**
     * Test that template variables are preserved in translations
     */
    public function testTemplateVariablesPreserved(): void {
        $referenceEntries = $this->parsePoFile($this->localeDir . '/' . $this->referenceLocale . '/locale.po');

        $keysWithVariables = [];
        foreach ($referenceEntries as $key => $text) {
            if (preg_match_all('/\{\$[a-zA-Z_]+\}/', $text, $matches)) {
                $keysWithVariables[$key] = $matches[0];
            }
        }

        $this->assertNotEmpty($keysWithVariables);

        foreach ($this->supportedLocales as $locale) {
            if ($locale === $this->referenceLocale) {
                continue;
            }

            $entries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');

            foreach ($keysWithVariables as $key => $expectedVars) {
                $text = $entries[$key] ?? '';
                foreach ($expectedVars as $variable) {
                    $this->assertStringContainsString(
                        $variable,
                        $text,
                        "Locale {$locale} key '{$key}' should contain template variable {$variable}"
                    );
                }
            }
        }
    }

    /**
     * Test that messages are not empty
     */
    public function testMessagesAreNotEmpty(): void {
        foreach ($this->supportedLocales as $locale) {
            $entries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');

            foreach ($entries as $key => $text) {
                $this->assertNotEmpty(
                    trim($text),
                    "Message '{$key}' in {$locale} should not be empty"
                );
            }
        }
    }

    /**
     * Test Cyrillic encoding for Ukrainian and Russian
     */
    public function testCyrillicEncodingForSlavicLocales(): void {
        foreach (['uk', 'ru'] as $locale) {
            $entries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');

            $cyrillicFound = false;
            foreach ($entries as $text) {
                if (preg_match('/[\p{Cyrillic}]/u', $text)) {
                    $cyrillicFound = true;
                    break;
                }
            }

            $this->assertTrue(
                $cyrillicFound,
                "Locale {$locale} should contain Cyrillic characters"
            );
        }
    }

    /**
     * Test critical v1.8.0 and Mailable message keys exist
     */
    public function testCriticalMessagesExist(): void {
        $criticalKeys = [
            'plugins.generic.academicCertificate.displayName',
            'plugins.generic.academicCertificate.description',
            'plugins.generic.academicCertificate.downloadCertificate',
            'plugins.generic.academicCertificate.settings',
            'plugins.generic.academicCertificate.settings.backgroundImages',
            'plugins.generic.academicCertificate.settings.certificateNumberPrefix',
            'plugins.generic.academicCertificate.email.name',
            'plugins.generic.academicCertificate.email.description',
            'plugins.generic.academicCertificate.error.accessDenied',
        ];

        foreach ($this->supportedLocales as $locale) {
            $entries = $this->parsePoFile($this->localeDir . '/' . $locale . '/locale.po');
            $actualKeys = array_keys($entries);

            foreach ($criticalKeys as $criticalKey) {
                $this->assertContains(
                    $criticalKey,
                    $actualKeys,
                    "Locale {$locale} should contain critical key '{$criticalKey}'"
                );
            }
        }
    }
}
