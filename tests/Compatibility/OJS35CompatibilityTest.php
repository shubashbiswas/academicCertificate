<?php
/**
 * OJS 3.5 LTS Compatibility Tests
 *
 * Tests plugin compatibility with OJS 3.5 LTS APIs and functionality.
 * OJS 3.5 uses the Repo facade pattern, Laravel mailables, and PHP 8.2+.
 */

require_once dirname(__FILE__) . '/../bootstrap.php';
require_once BASE_SYS_DIR . '/AcademicCertificatePlugin.php';
require_once BASE_SYS_DIR . '/classes/CertificateDAO.php';
require_once BASE_SYS_DIR . '/classes/AcademicCertificateMailable.php';

use APP\plugins\generic\academicCertificate\AcademicCertificatePlugin;
use APP\plugins\generic\academicCertificate\classes\AcademicCertificateMailable;
use APP\plugins\generic\academicCertificate\classes\CertificateDAO;

class OJS35CompatibilityTest extends TestCase
{
    /** @var AcademicCertificatePlugin */
    private $plugin;

    protected function setUp(): void
    {
        parent::setUp();

        // Skip if not testing OJS 3.5
        if (!$this->isOJSVersion('3.5')) {
            $this->markTestSkipped('This test is for OJS 3.5 LTS only');
        }

        $this->plugin = new AcademicCertificatePlugin();
    }

    protected function tearDown(): void
    {
        $this->plugin = null;
        parent::tearDown();
    }

    /**
     * Test plugin registration in OJS 3.5 LTS
     */
    public function testPluginRegistration(): void
    {
        $this->requireOJSVersion('3.5');

        $registered = $this->plugin->register('generic', BASE_SYS_DIR, 1);

        $this->assertTrue($registered, 'Plugin should register successfully in OJS 3.5 LTS');
    }

    /**
     * Test Repo facade availability in OJS 3.5 LTS
     */
    public function testRepoFacadeAvailability(): void
    {
        $this->requireOJSVersion('3.5');

        $this->assertTrue(
            class_exists('APP\\facades\\Repo'),
            'Repo facade should exist in OJS 3.5 LTS'
        );
    }

    /**
     * Test User Repository in OJS 3.5 LTS
     */
    public function testUserRepository(): void
    {
        $this->requireOJSVersion('3.5');

        $userRepo = \APP\facades\Repo::user();
        $this->assertNotNull($userRepo, 'User repository should be available in OJS 3.5 LTS');
    }

    /**
     * Test Submission Repository in OJS 3.5 LTS
     */
    public function testSubmissionRepository(): void
    {
        $this->requireOJSVersion('3.5');

        $submissionRepo = \APP\facades\Repo::submission();
        $this->assertNotNull($submissionRepo, 'Submission repository should be available in OJS 3.5 LTS');
    }

    /**
     * Test core PKP/APP classes exist in OJS 3.5 LTS
     */
    public function testCoreClassesCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $this->assertTrue(
            class_exists('PKP\\db\\DAORegistry'),
            'PKP\\db\\DAORegistry should exist in OJS 3.5 LTS'
        );

        $this->assertTrue(
            class_exists('PKP\\plugins\\PluginRegistry'),
            'PKP\\plugins\\PluginRegistry should exist in OJS 3.5 LTS'
        );

        $this->assertTrue(
            class_exists('PKP\\facades\\Locale'),
            'PKP\\facades\\Locale should exist in OJS 3.5 LTS'
        );

        $this->assertTrue(
            class_exists('TemplateManager'),
            'TemplateManager should exist'
        );

        $this->assertTrue(
            class_exists('Application'),
            'Application should exist'
        );
    }

    /**
     * Test custom DAO compatibility
     */
    public function testCustomDAOCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        \PKP\db\DAORegistry::registerDAO('CertificateDAO', new CertificateDAO());
        $dao = \PKP\db\DAORegistry::getDAO('CertificateDAO');

        $this->assertNotNull($dao);
        $this->assertInstanceOf(CertificateDAO::class, $dao);
    }

    /**
     * Test database schema compatibility
     */
    public function testDatabaseSchemaCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $migrationContent = file_get_contents(BASE_SYS_DIR . '/classes/migration/AcademicCertificateInstallMigration.php');
        $expectedTables = [
            'reviewer_certificates',
            'reviewer_certificate_templates',
            'reviewer_certificate_settings',
        ];

        foreach ($expectedTables as $table) {
            $this->assertStringContainsString($table, $migrationContent, "Migration should define table $table");
        }
    }

    /**
     * Test hooks compatibility in OJS 3.5 LTS
     */
    public function testHooksCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $coreContent = file_get_contents(BASE_SYS_DIR . '/AcademicCertificatePlugin.php');
        $navContent = file_get_contents(BASE_SYS_DIR . '/classes/services/CertificateNavigationMenuService.php');

        $requiredHooks = [
            'LoadHandler' => $coreContent,
            'TemplateManager::display' => $coreContent,
            'Mailer::Mailables' => $coreContent,
            'NavigationMenus::itemTypes' => $navContent,
            'NavigationMenus::displaySettings' => $navContent,
        ];

        foreach ($requiredHooks as $hook => $source) {
            $this->assertStringContainsString($hook, $source, "Hook $hook should be registered");
        }
    }

    /**
     * Test Mailable class compatibility for OJS 3.5 LTS email system
     */
    public function testMailableCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $this->assertTrue(
            class_exists(AcademicCertificateMailable::class),
            'AcademicCertificateMailable should be loadable in OJS 3.5 LTS'
        );
    }

    /**
     * Test TemplateManager compatibility
     */
    public function testTemplateManagerCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $templateManager = TemplateManager::getManager();
        $this->assertNotNull($templateManager);

        $templateManager->assign('testVar', 'testValue');
        $this->assertTrue(true, 'TemplateManager should work in OJS 3.5 LTS');
    }

    /**
     * Test Application class compatibility
     */
    public function testApplicationCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $app = Application::get();
        $this->assertNotNull($app, 'Application should be available in OJS 3.5 LTS');

        $request = $app->getRequest();
        $this->assertNotNull($request, 'Request should be available in OJS 3.5 LTS');
    }

    /**
     * Test plugin settings in OJS 3.5 LTS
     */
    public function testPluginSettings(): void
    {
        $this->requireOJSVersion('3.5');

        $contextId = 1;

        $this->plugin->updateSetting($contextId, 'testSetting', 'testValue');
        $value = $this->plugin->getSetting($contextId, 'testSetting');

        $this->assertEquals('testValue', $value, 'Plugin settings should work in OJS 3.5 LTS');
    }

    /**
     * Test email templates compatibility
     */
    public function testEmailTemplatesCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $emailTemplateFile = BASE_SYS_DIR . '/emailTemplates.xml';
        $this->assertFileExists($emailTemplateFile);
        $this->assertFileIsReadable($emailTemplateFile);
    }

    /**
     * Test locale files compatibility (PO format used by OJS 3.5 LTS)
     */
    public function testLocaleFilesCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $localeFile = BASE_SYS_DIR . '/locale/en/locale.po';
        $this->assertFileExists($localeFile);
        $this->assertFileIsReadable($localeFile);
    }

    /**
     * Test migration system compatibility
     */
    public function testMigrationSystemCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $installMigration = BASE_SYS_DIR . '/classes/migration/AcademicCertificateInstallMigration.php';
        $upgradeMigration = BASE_SYS_DIR . '/classes/migration/AcademicCertificateUpgradeMigration.php';

        $this->assertFileExists($installMigration);
        $this->assertFileIsReadable($installMigration);
        $this->assertFileExists($upgradeMigration);
        $this->assertFileIsReadable($upgradeMigration);
    }

    /**
     * Test TCPDF library availability in vendor directory
     */
    public function testTCPDFCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $tcpdfPath = BASE_SYS_DIR . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        $this->assertFileExists($tcpdfPath);
        $this->assertFileIsReadable($tcpdfPath);
    }

    /**
     * Test PHP 8.2+ compatibility (required by OJS 3.5 LTS)
     */
    public function testPHP82PlusCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $this->assertTrue(
            version_compare(PHP_VERSION, '8.2.0', '>='),
            'OJS 3.5 LTS requires PHP 8.2 or higher; running ' . PHP_VERSION
        );
    }

    /**
     * Test plugin entry methods exist
     */
    public function testPluginMethodsExist(): void
    {
        $this->requireOJSVersion('3.5');

        $this->assertTrue(
            method_exists($this->plugin, 'register'),
            'Plugin should have register method'
        );

        $this->assertTrue(
            method_exists($this->plugin, 'manage'),
            'Plugin should have manage method'
        );

        $this->assertTrue(
            method_exists($this->plugin, 'getInstallMigration'),
            'Plugin should have getInstallMigration method'
        );
    }

    /**
     * Test API endpoint compatibility
     */
    public function testAPIEndpointCompatibility(): void
    {
        $this->requireOJSVersion('3.5');

        $handlerContent = file_get_contents(BASE_SYS_DIR . '/controllers/CertificateHandler.php');
        $expectedOperations = [
            'function download(',
            'function verify(',
            'function preview(',
            'function myCertificates(',
            'function generateBatch(',
        ];

        foreach ($expectedOperations as $operation) {
            $this->assertStringContainsString($operation, $handlerContent, "Handler operation $operation should exist");
        }
    }
}
