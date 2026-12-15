<?php
/**
 * Sync missing translation keys from locale/en/locale.po to all 31 OJS 3.5 LTS locale.po files,
 * preserving all existing native translations.
 */

$pluginRoot = dirname(__DIR__, 4);
$localeDir = $pluginRoot . '/locale';
$referenceFile = $localeDir . '/en/locale.po';

function parsePoEntries(string $file): array {
    if (!is_file($file)) {
        return [];
    }
    $entries = [];
    $id = null;
    $str = null;
    $mode = null;

    foreach (file($file) as $line) {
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

function escapePoString(string $value): string {
    return str_replace(
        ["\\", "\"", "\r", "\n", "\t"],
        ["\\\\", "\\\"", "", "\\n", "\\t"],
        $value
    );
}

$reference = parsePoEntries($referenceFile);
if (empty($reference)) {
    fwrite(STDERR, "Failed to parse reference locale: {$referenceFile}\n");
    exit(1);
}

$dirs = glob($localeDir . '/*', GLOB_ONLYDIR) ?: [];
$updatedCount = 0;

foreach ($dirs as $dir) {
    $locale = basename($dir);
    $poFile = $dir . '/locale.po';
    $existing = parsePoEntries($poFile);

    $out = [
        'msgid ""',
        'msgstr ""',
        '"Project-Id-Version: academicCertificate 1.8.0\n"',
        '"Report-Msgid-Bugs-To: \n"',
        '"POT-Creation-Date: 2026-06-11 00:00+0000\n"',
        '"PO-Revision-Date: ' . gmdate('Y-m-d H:i+0000') . '\n"',
        '"Last-Translator: \n"',
        '"Language-Team: \n"',
        '"Language: ' . $locale . '\n"',
        '"MIME-Version: 1.0\n"',
        '"Content-Type: text/plain; charset=UTF-8\n"',
        '"Content-Transfer-Encoding: 8bit\n"',
        '',
    ];

    foreach ($reference as $key => $enValue) {
        $val = (isset($existing[$key]) && trim($existing[$key]) !== '') ? $existing[$key] : $enValue;
        $out[] = 'msgid "' . escapePoString($key) . '"';
        $out[] = 'msgstr "' . escapePoString($val) . '"';
        $out[] = '';
    }

    file_put_contents($poFile, implode("\n", $out));
    $updatedCount++;
}

echo "Synced {$updatedCount} OJS 3.5 LTS locales (" . count($reference) . " keys each).\n";
