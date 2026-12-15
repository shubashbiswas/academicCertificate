<?php
/**
 * @file tests/Compatibility/ClassLoadingTest.php
 *
 * OJS 3.5 LTS Class Loading Compatibility Tests
 *
 * Tests that all classes use proper namespaces/imports and can be loaded
 * correctly in OJS 3.5 LTS's stricter class loading environment.
 */

namespace APP\plugins\generic\academicCertificate\tests\compatibility;

class ClassLoadingTest {

    private $errors = [];
    private $warnings = [];
    private $passed = 0;
    private $failed = 0;

    /**
     * Run all class loading tests
     */
    public function runAll() {
        echo "=================================\n";
        echo "OJS 3.5 LTS CLASS LOADING TESTS\n";
        echo "=================================\n\n";

        $this->testCertificateClassNamespace();
        $this->testCoreClassReferences();
        $this->testDAOClassReferences();
        $this->testPluginClassReferences();
        $this->testAllFilesForUnqualifiedReferences();

        $this->printResults();
        return count($this->errors) === 0;
    }

    /**
     * Check whether a class reference is either imported with `use` or fully qualified.
     */
    private function hasClassReference(string $content, string $fqcn, string $shortName): bool {
        $escapedFqcn = preg_quote($fqcn, '/');
        $hasUse = (bool) preg_match('/^use\s+' . $escapedFqcn . '\s*;/m', $content);
        $hasQualified = (bool) preg_match('/\\\\' . $escapedFqcn . '/', $content);
        return $hasUse || $hasQualified;
    }

    /**
     * Test Certificate class extends PKP\core\DataObject and imports Core
     */
    private function testCertificateClassNamespace() {
        echo "[TEST] Certificate class namespace...\n";

        $file = dirname(__DIR__, 2) . '/classes/Certificate.php';
        $content = file_get_contents($file);

        $extendsQualified = (bool) preg_match('/class\s+Certificate\s+extends\s+\\\\PKP\\\\core\\\\DataObject/', $content);
        $extendsImported = (bool) (
            preg_match('/^use\s+PKP\\\\core\\\\DataObject;/m', $content) &&
            preg_match('/class\s+Certificate\s+extends\s+DataObject/', $content)
        );

        if ($extendsQualified || $extendsImported) {
            echo "  ✓ Certificate extends PKP\\core\\DataObject\n";
            $this->passed++;
        } else {
            $this->addError("Certificate does not extend PKP\\core\\DataObject");
        }

        if ($this->hasClassReference($content, 'PKP\\core\\Core', 'Core')) {
            echo "  ✓ Core references in Certificate.php are properly namespaced\n";
            $this->passed++;
        } else {
            $this->addError("Missing PKP\\core\\Core namespace import or qualification in Certificate.php");
        }
    }

    /**
     * Test all Core class references are properly namespaced
     */
    private function testCoreClassReferences() {
        echo "\n[TEST] Core class references...\n";

        $files = [
            'classes/Certificate.php',
            'AcademicCertificatePlugin.php',
            'controllers/CertificateHandler.php',
        ];

        foreach ($files as $file) {
            $fullPath = dirname(__DIR__, 2) . '/' . $file;
            if (!file_exists($fullPath)) {
                $this->addWarning("File not found: $file");
                continue;
            }

            $content = file_get_contents($fullPath);
            if (strpos($content, 'Core::') !== false && !$this->hasClassReference($content, 'PKP\\core\\Core', 'Core')) {
                $this->addError("Unqualified Core:: reference without `use PKP\\core\\Core;` in $file");
            } else {
                echo "  ✓ $file uses properly namespaced Core references\n";
                $this->passed++;
            }
        }
    }

    /**
     * Test DAO class references
     */
    private function testDAOClassReferences() {
        echo "\n[TEST] DAO class references...\n";

        $file = dirname(__DIR__, 2) . '/classes/CertificateDAO.php';
        $content = file_get_contents($file);

        $extendsQualified = (bool) preg_match('/class\s+CertificateDAO\s+extends\s+\\\\PKP\\\\db\\\\DAO/', $content);
        $extendsImported = (bool) (
            preg_match('/^use\s+PKP\\\\db\\\\DAO;/m', $content) &&
            preg_match('/class\s+CertificateDAO\s+extends\s+DAO/', $content)
        );

        if ($extendsQualified || $extendsImported) {
            echo "  ✓ CertificateDAO extends PKP\\db\\DAO\n";
            $this->passed++;
        } else {
            $this->addError("CertificateDAO does not extend PKP\\db\\DAO");
        }

        if (preg_match('/^use\s+PKP\\\\db\\\\DAOResultFactory;/m', $content)) {
            echo "  ✓ DAOResultFactory properly imported\n";
            $this->passed++;
        }
    }

    /**
     * Test plugin class references
     */
    private function testPluginClassReferences() {
        echo "\n[TEST] Plugin class references...\n";

        $file = dirname(__DIR__, 2) . '/AcademicCertificatePlugin.php';
        $content = file_get_contents($file);

        $extendsQualified = (bool) preg_match('/class\s+AcademicCertificatePlugin\s+extends\s+\\\\PKP\\\\plugins\\\\GenericPlugin/', $content);
        $extendsImported = (bool) (
            preg_match('/^use\s+PKP\\\\plugins\\\\GenericPlugin;/m', $content) &&
            preg_match('/class\s+AcademicCertificatePlugin\s+extends\s+GenericPlugin/', $content)
        );

        if ($extendsQualified || $extendsImported) {
            echo "  ✓ Plugin extends PKP\\plugins\\GenericPlugin\n";
            $this->passed++;
        } else {
            $this->addError("Plugin does not extend PKP\\plugins\\GenericPlugin");
        }

        $requiredUses = [
            'PKP\\plugins\\GenericPlugin',
            'PKP\\db\\DAORegistry',
            'PKP\\plugins\\Hook',
            'APP\\core\\Application',
        ];

        foreach ($requiredUses as $useClass) {
            if (preg_match('/^use\s+' . preg_quote($useClass, '/') . ';/m', $content)) {
                echo "  ✓ Imports $useClass\n";
                $this->passed++;
            } else {
                $this->addError("Missing import $useClass in AcademicCertificatePlugin.php");
            }
        }
    }

    /**
     * Scan plugin PHP files for unqualified references without matching `use` statements
     */
    private function testAllFilesForUnqualifiedReferences() {
        echo "\n[TEST] Scanning all plugin files for unqualified references...\n";

        $baseDir = str_replace('\\', '/', dirname(__DIR__, 2));
        $phpFiles = $this->getPhpFiles($baseDir);

        $checks = [
            'PKP\\core\\Core' => [
                'pattern' => '/(?<!\\\\)(?<!\\\\PKP\\\\core\\\\)Core::getCurrentDate/',
                'description' => 'Unqualified Core::getCurrentDate()',
            ],
            'PKP\\core\\DataObject' => [
                'pattern' => '/extends\s+DataObject(?!\w)/',
                'description' => 'Unqualified DataObject parent class',
            ],
            'PKP\\db\\DAO' => [
                'pattern' => '/class\s+\w+DAO\s+extends\s+DAO(?!\w)/',
                'description' => 'Unqualified DAO parent class',
            ],
        ];

        foreach ($phpFiles as $file) {
            $relativePath = str_replace($baseDir . '/', '', $file);
            $content = file_get_contents($file);

            foreach ($checks as $fqcn => $check) {
                if (preg_match($check['pattern'], $content) && !preg_match('/^use\s+' . preg_quote($fqcn, '/') . ';/m', $content)) {
                    $this->addError("{$check['description']} without `use $fqcn;` in $relativePath");
                }
            }
        }

        if (count($this->errors) === 0) {
            echo "  ✓ No unqualified references found in codebase\n";
            $this->passed++;
        }
    }

    /**
     * Get all PHP files in plugin directory recursively (excluding tests, lib, vendor, ojs-test)
     */
    private function getPhpFiles($dir) {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() &&
                ($file->getExtension() === 'php' ||
                 pathinfo($file->getFilename(), PATHINFO_EXTENSION) === 'inc.php')) {
                $path = str_replace('\\', '/', $file->getPathname());
                if (strpos($path, '/tests/') === false &&
                    strpos($path, '/lib/') === false &&
                    strpos($path, '/vendor/') === false &&
                    strpos($path, '/ojs-test/') === false) {
                    $files[] = $path;
                }
            }
        }

        return $files;
    }

    /**
     * Add error message
     */
    private function addError($message) {
        $this->errors[] = $message;
        $this->failed++;
        echo "  ✗ ERROR: $message\n";
    }

    /**
     * Add warning message
     */
    private function addWarning($message) {
        $this->warnings[] = $message;
        echo "  ⚠ WARNING: $message\n";
    }

    /**
     * Print test results
     */
    private function printResults() {
        echo "\n=================================\n";
        echo "TEST RESULTS\n";
        echo "=================================\n";
        echo "Passed: " . $this->passed . "\n";
        echo "Failed: " . $this->failed . "\n";
        echo "Warnings: " . count($this->warnings) . "\n";

        if (count($this->errors) > 0) {
            echo "\nERRORS:\n";
            foreach ($this->errors as $i => $error) {
                echo ($i + 1) . ". $error\n";
            }
        }

        if (count($this->warnings) > 0) {
            echo "\nWARNINGS:\n";
            foreach ($this->warnings as $i => $warning) {
                echo ($i + 1) . ". $warning\n";
            }
        }

        if (count($this->errors) === 0) {
            echo "\n✓ ALL TESTS PASSED - OJS 3.5 LTS COMPATIBLE!\n";
        } else {
            echo "\n✗ TESTS FAILED - FIX ERRORS ABOVE\n";
        }
    }
}

// Run tests if called directly
if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    $test = new ClassLoadingTest();
    $success = $test->runAll();
    exit($success ? 0 : 1);
}
