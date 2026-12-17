<?php
/**
 * Unit tests for extended Academic Certificate Manager features:
 * - Overlay layout blocks (qr, signature, seal)
 * - Editorial certificate record creation
 * - ORCID / roleType variables and Annual Consolidated Review Summary PDF
 * - Editor eligibility role mapping & notification guards
 */

require_once dirname(__FILE__) . '/../bootstrap.php';
require_once BASE_SYS_DIR . '/classes/Certificate.php';
require_once BASE_SYS_DIR . '/classes/CertificateDAO.php';
require_once BASE_SYS_DIR . '/classes/CertificateLayout.php';
require_once BASE_SYS_DIR . '/classes/CertificateGenerator.php';
require_once BASE_SYS_DIR . '/classes/services/CertificateRecordService.php';
require_once BASE_SYS_DIR . '/classes/services/EditorEligibilityService.php';
require_once BASE_SYS_DIR . '/classes/services/CertificateNotificationService.php';

use APP\plugins\generic\academicCertificate\classes\Certificate;
use APP\plugins\generic\academicCertificate\classes\CertificateGenerator;
use APP\plugins\generic\academicCertificate\classes\CertificateLayout;
use APP\plugins\generic\academicCertificate\classes\services\CertificateNotificationService;
use APP\plugins\generic\academicCertificate\classes\services\CertificateRecordService;
use APP\plugins\generic\academicCertificate\classes\services\EditorEligibilityService;
use PKP\security\Role;

class ExtendedFeaturesTest extends TestCase
{
    public function testLayoutIncludesOverlayAndQrBlocks(): void
    {
        $defaults = CertificateLayout::getDefaultBlocks();

        $this->assertArrayHasKey('qr', $defaults);
        $this->assertArrayHasKey('signature', $defaults);
        $this->assertArrayHasKey('seal', $defaults);
        $this->assertTrue($defaults['qr']['visible']);
        $this->assertFalse($defaults['signature']['visible']);
        $this->assertFalse($defaults['seal']['visible']);

        $parsed = CertificateLayout::parse(json_encode([
            'qr' => ['x' => 10, 'y' => 70, 'w' => 14, 'visible' => true],
            'signature' => ['visible' => true],
        ]));
        $this->assertEquals(10, $parsed['qr']['x']);
        $this->assertTrue($parsed['signature']['visible']);
        $this->assertFalse($parsed['seal']['visible']);
    }

    public function testCreateEditorCertificateSupportsGeneralAndSubmissionScoped(): void
    {
        $plugin = new class {
            public function getSetting($contextId, $name) {
                return $name === 'certificateNumberPrefix' ? 'ACM' : null;
            }
            public function updateSetting($contextId, $name, $value, $type = 'string') {}
            public function getCertificateDao() { return null; }
        };

        $general = CertificateRecordService::createEditorCertificate($plugin, 42, 0, 1, 'en', 'Section Editor');
        $this->assertEquals(Certificate::TYPE_EDITOR, $general->getCertificateType());
        $this->assertEquals(42, $general->getUserId());
        $this->assertEquals(0, $general->getSubmissionId());
        $this->assertEquals(-42, $general->getReviewId());
        $this->assertEquals('Section Editor', $general->getRoleType());
        $this->assertStringStartsWith('ACM-EDT-', $general->getCertificateNumber());

        $scoped = CertificateRecordService::createEditorCertificate($plugin, 42, 99, 1, 'en', 'Journal Editor');
        $this->assertEquals(99, $scoped->getSubmissionId());
        $this->assertEquals(99, $scoped->getReviewId());
    }

    public function testPreviewVariablesIncludeOrcidAndRoleTypeAndGenerateAnnualPdf(): void
    {
        $generator = new CertificateGenerator();
        $generator->setContext($this->createMockContext(1, 'Test Journal', 'TJ'));
        $generator->setPreviewMode(true);
        $generator->setTemplateSettings([
            'templatePreset' => 'classic',
            'pageOrientation' => 'L',
            'fontFamily' => 'helvetica',
            'fontSize' => 12,
            'headerText' => 'EDITORIAL SERVICE',
            'bodyTemplate' => '{{$recipientName}} ({{$roleType}}) ORCID: {{$orcid}}',
            'footerText' => '{{$journalName}}',
            'includeQRCode' => true,
            'layoutReviewer' => CertificateLayout::encode(CertificateLayout::getDefaultBlocks()),
        ]);

        $previewPdf = $generator->generatePDF();
        $this->assertStringStartsWith('%PDF-', $previewPdf);
        $this->assertStringContainsString('/certificate/verify/PREVIEW12345', $previewPdf);

        $reviewer = $this->createMockUser(7, 'Ada', 'Lovelace', 'ada@example.org');
        $annualPdf = $generator->generateAnnualSummaryPDF(
            $reviewer,
            $this->createMockContext(1, 'Test Journal', 'TJ'),
            2026,
            [
                ['date' => '2026-03-10', 'title' => 'Sample Manuscript', 'code' => 'ACM-REV-2026-000001'],
                ['date' => '2026-08-22', 'title' => 'Another Paper', 'code' => 'ACM-REV-2026-000002'],
            ],
            false
        );
        $this->assertStringStartsWith('%PDF-', $annualPdf);
    }

    public function testEditorRoleLabelAndNotificationRevokedGuard(): void
    {
        $this->assertEquals('Journal Editor', EditorEligibilityService::formatRoleLabel(0x00000010));
        $this->assertEquals('Section Editor', EditorEligibilityService::formatRoleLabel(0x00000011));

        $revoked = new Certificate();
        $revoked->setStatus(Certificate::STATUS_REVOKED);
        $revoked->setUserId(1);

        $plugin = new class {
            public function getPluginPath() { return BASE_SYS_DIR; }
        };

        $this->assertFalse(
            CertificateNotificationService::sendForCertificate(
                $plugin,
                $revoked,
                $this->createMockContext(1, 'Test Journal', 'TJ'),
                \APP\core\Application::get()->getRequest()
            )
        );
    }

    public function testConditionalTemplateBlocksAndRichPreviewMetadata(): void
    {
        $generator = new CertificateGenerator();
        $generator->setContext($this->createMockContext(1, 'Test Journal', 'TJ'));
        $generator->setPreviewMode(true);

        $getVars = new \ReflectionMethod($generator, 'getTemplateVariables');
        $vars = $getVars->invoke($generator);

        foreach ([
            'affiliation', 'country', 'orcid', 'orcidUrl', 'journalIssn', 'journalUrl', 'publisher',
            'sectionName', 'doi', 'doiUrl', 'articleUrl', 'issueDetails', 'pages', 'reviewRound',
            'reviewCount', 'verifyUrl',
        ] as $key) {
            $this->assertArrayHasKey($key, $vars, "Preview variables should define '$key'");
            $this->assertNotEmpty($vars[$key], "Preview variable '$key' should be populated");
        }

        $replace = new \ReflectionMethod($generator, 'replaceVariables');
        $tpl = "Title\n{{?doi}}DOI: {{\$doi}}\n{{/doi}}{{?missing}}Hidden: {{\$missing}}\n{{/missing}}End";
        $rendered = $replace->invoke($generator, $tpl, ['doi' => '10.1234/abc', 'missing' => '']);
        $this->assertEquals("Title\nDOI: 10.1234/abc\nEnd", $rendered);

        $nested = '{{?issueDetails}}{{$issueDetails}}{{?pages}}, pp. {{$pages}}{{/pages}}{{/issueDetails}}';
        $this->assertEquals('Vol. 4 (2026)', $replace->invoke($generator, $nested, ['issueDetails' => 'Vol. 4 (2026)', 'pages' => '']));
        $this->assertEquals('Vol. 4 (2026), pp. 10-20', $replace->invoke($generator, $nested, ['issueDetails' => 'Vol. 4 (2026)', 'pages' => '10-20']));
    }

    public function testNormalizePluginRegistryWorksViaHookCallWithoutReferenceWarning(): void
    {
        require_once BASE_SYS_DIR . '/AcademicCertificatePlugin.php';
        $plugin = new \APP\plugins\generic\academicCertificate\AcademicCertificatePlugin();

        $pluginsMap = [];
        $args = [&$pluginsMap];
        $result = call_user_func_array(
            [$plugin, 'normalizePluginRegistry'],
            ['PluginRegistry::categoryLoaded::generic', $args]
        );

        $this->assertFalse($result);
        $this->assertSame($plugin, $pluginsMap['academiccertificateplugin']);
        $this->assertSame($plugin, $pluginsMap['reviewercertificateplugin']);
    }

    public function testEnsureSchemaAndMigrationsDoNotReferenceRemovedUserDao(): void
    {
        $files = [
            BASE_SYS_DIR . '/AcademicCertificatePlugin.php',
            BASE_SYS_DIR . '/classes/migration/AcademicCertificateInstallMigration.php',
            BASE_SYS_DIR . '/classes/migration/AcademicCertificateUpgradeMigration.php',
        ];
        foreach ($files as $file) {
            $contents = file_get_contents($file);
            $this->assertStringNotContainsString(
                "getDAO('UserDAO')",
                $contents,
                basename($file) . ' must not call removed OJS 3.5 UserDAO'
            );
        }
    }

    public function testCertificateDaoDefinesUpdateFallbackAndMigrationsSupportDbStatement(): void
    {
        require_once BASE_SYS_DIR . '/classes/CertificateDAO.php';
        $dao = new \APP\plugins\generic\academicCertificate\classes\CertificateDAO();

        $this->assertTrue(method_exists($dao, 'update'), 'CertificateDAO must define update() even if base DAO omits it');
        $this->assertSame(0, $dao->update('UPDATE reviewer_certificates SET status = ? WHERE certificate_id = ?', ['valid', 1]));

        $upgradeSrc = file_get_contents(BASE_SYS_DIR . '/classes/migration/AcademicCertificateUpgradeMigration.php');
        $installSrc = file_get_contents(BASE_SYS_DIR . '/classes/migration/AcademicCertificateInstallMigration.php');
        $this->assertStringContainsString('DB::statement', $upgradeSrc);
        $this->assertStringContainsString('DB::statement', $installSrc);
    }

    public function testBuildPageUrlRoutesViaDispatcherFromComponentContext(): void
    {
        require_once BASE_SYS_DIR . '/AcademicCertificatePlugin.php';
        if (!class_exists('PKP\core\PKPApplication')) {
            eval('namespace PKP\core; class PKPApplication { public const ROUTE_PAGE = "page"; public const ROUTE_COMPONENT = "component"; }');
        }

        $dispatcher = new class {
            public function url($request, $shortcut, $context = null, $page = null, $op = null, $path = null)
            {
                $base = 'https://scholarsjournal.net/index.php/j/' . $shortcut . '/' . $page . '/' . $op;
                return $path ? $base . '/' . implode('/', $path) : $base;
            }
        };

        $componentRouterRequest = new class($dispatcher) {
            private $dispatcher;
            public function __construct($dispatcher) { $this->dispatcher = $dispatcher; }
            public function getDispatcher() { return $this->dispatcher; }
            public function url($context = null, $page = null, $op = null, $path = null)
            {
                throw new \RuntimeException('Path must be null when calling PKPComponentRouter::url()');
            }
        };

        $url = \APP\plugins\generic\academicCertificate\AcademicCertificatePlugin::buildPageUrl(
            $componentRouterRequest,
            'certificate',
            'verify',
            ['ABCDEF1234567890']
        );
        $this->assertSame(
            'https://scholarsjournal.net/index.php/j/page/certificate/verify/ABCDEF1234567890',
            $url
        );
    }

    public function testVerifyHandlerRegexParsesUriWithoutDelimiterWarning(): void
    {
        $handlerSrc = file_get_contents(BASE_SYS_DIR . '/controllers/CertificateHandler.php');
        $this->assertStringNotContainsString("'#/certificate/verify/", $handlerSrc);
        $this->assertStringContainsString("'~/certificate/verify/", $handlerSrc);

        $matches = [];
        $matched = preg_match(
            '~/certificate/verify/([A-Fa-f0-9]{8,32})(?:[/?#]|$)~',
            '/index.php/journal/certificate/verify/A1B2C3D4E5F60001?foo=1#top',
            $matches
        );
        $this->assertSame(1, $matched);
        $this->assertSame('A1B2C3D4E5F60001', $matches[1]);
    }
}
