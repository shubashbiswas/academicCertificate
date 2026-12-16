<?php
/**
 * Unit tests for premade certificate template presets and vector PDF generation.
 */

require_once dirname(__FILE__) . '/../bootstrap.php';
require_once BASE_SYS_DIR . '/classes/Certificate.php';
require_once BASE_SYS_DIR . '/classes/CertificateLayout.php';
require_once BASE_SYS_DIR . '/classes/CertificateTemplatePresets.php';
require_once BASE_SYS_DIR . '/classes/CertificateGenerator.php';

use APP\plugins\generic\academicCertificate\classes\Certificate;
use APP\plugins\generic\academicCertificate\classes\CertificateGenerator;
use APP\plugins\generic\academicCertificate\classes\CertificateLayout;
use APP\plugins\generic\academicCertificate\classes\CertificateTemplatePresets;

class CertificateTemplatePresetsTest extends TestCase
{
    public function testAllFivePresetsAreDefined(): void
    {
        $presets = CertificateTemplatePresets::getPresets();

        $this->assertCount(5, $presets);
        $this->assertArrayHasKey(CertificateTemplatePresets::PRESET_CLASSIC, $presets);
        $this->assertArrayHasKey(CertificateTemplatePresets::PRESET_MODERN, $presets);
        $this->assertArrayHasKey(CertificateTemplatePresets::PRESET_ACADEMIC, $presets);
        $this->assertArrayHasKey(CertificateTemplatePresets::PRESET_MINIMAL, $presets);
        $this->assertArrayHasKey(CertificateTemplatePresets::PRESET_CORPORATE, $presets);
    }

    public function testPresetNormalization(): void
    {
        $this->assertEquals('classic', CertificateTemplatePresets::normalizeKey('CLASSIC'));
        $this->assertEquals('modern', CertificateTemplatePresets::normalizeKey(' modern '));
        $this->assertEquals('custom', CertificateTemplatePresets::normalizeKey('unknown'));
        $this->assertEquals('custom', CertificateTemplatePresets::normalizeKey(null));
    }

    public function testEachPresetHasValidMetadataLayoutsAndTexts(): void
    {
        $presets = CertificateTemplatePresets::getPresets();
        $requiredTypes = ['reviewer', 'acceptance', 'author', 'editor'];

        foreach ($presets as $id => $preset) {
            $this->assertContains($preset['pageOrientation'], ['P', 'L'], "Preset $id orientation must be P or L");
            $this->assertContains($preset['fontFamily'], ['helvetica', 'times', 'courier', 'dejavusans']);
            $this->assertCount(3, $preset['textColor']);
            $this->assertCount(3, $preset['accentColor']);
            $this->assertCount(3, $preset['secondaryColor']);

            $parsedLayout = CertificateLayout::parse(CertificateLayout::encode($preset['layouts']));
            $this->assertArrayHasKey('header', $parsedLayout);
            $this->assertArrayHasKey('body', $parsedLayout);
            $this->assertArrayHasKey('footer', $parsedLayout);
            $this->assertArrayHasKey('code', $parsedLayout);

            foreach ($requiredTypes as $type) {
                $this->assertArrayHasKey($type, $preset['texts'], "Preset $id missing texts for $type");
                $this->assertNotEmpty($preset['texts'][$type]['header']);
                $this->assertNotEmpty($preset['texts'][$type]['body']);
            }
        }
    }

    public function testGeneratePDFForAllFivePremadePresets(): void
    {
        $context = $this->createMockContext(1, 'Journal of Open Science', 'JOS');
        $presets = CertificateTemplatePresets::getPresets();

        foreach ($presets as $id => $preset) {
            $generator = new CertificateGenerator();
            $generator->setContext($context);
            $generator->setPreviewMode(true);
            $generator->setTemplateSettings([
                'templatePreset' => $id,
                'pageOrientation' => $preset['pageOrientation'],
                'fontFamily' => $preset['fontFamily'],
                'fontSize' => $preset['fontSize'],
                'textColorR' => $preset['textColor'][0],
                'textColorG' => $preset['textColor'][1],
                'textColorB' => $preset['textColor'][2],
                'layoutReviewer' => CertificateLayout::encode($preset['layouts']),
                'headerText' => $preset['texts']['reviewer']['header'],
                'bodyTemplate' => $preset['texts']['reviewer']['body'],
                'footerText' => $preset['texts']['reviewer']['footer'],
                'includeQRCode' => true,
            ]);

            $pdf = $generator->generatePDF();
            $this->assertValidPDF($pdf, "Preset '$id' should generate a valid PDF");
        }
    }

    public function testGeneratePDFForAllCertificateTypesAcrossRedesignedPresets(): void
    {
        $context = $this->createMockContext(1, 'Journal of Open Science', 'JOS');
        $presets = CertificateTemplatePresets::getPresets();
        $types = [
            Certificate::TYPE_REVIEWER => 'layoutReviewer',
            Certificate::TYPE_ACCEPTANCE => 'layoutAcceptance',
            Certificate::TYPE_AUTHOR => 'layoutAuthor',
            Certificate::TYPE_EDITOR => 'layoutEditor',
        ];

        foreach ($presets as $id => $preset) {
            foreach ($types as $type => $layoutKey) {
                $generator = new CertificateGenerator();
                $generator->setContext($context);
                $generator->setCertificateType($type);
                $generator->setPreviewMode(true);
                $generator->setTemplateSettings([
                    'templatePreset' => $id,
                    'pageOrientation' => $preset['pageOrientation'],
                    'fontFamily' => $preset['fontFamily'],
                    'fontSize' => $preset['fontSize'],
                    'textColorR' => $preset['textColor'][0],
                    'textColorG' => $preset['textColor'][1],
                    'textColorB' => $preset['textColor'][2],
                    $layoutKey => CertificateLayout::encode($preset['layouts']),
                    'headerText' => $preset['texts'][$type]['header'],
                    'bodyTemplate' => $preset['texts'][$type]['body'],
                    'footerText' => $preset['texts'][$type]['footer'],
                    'includeQRCode' => true,
                ]);

                $pdf = $generator->generatePDF();
                $this->assertValidPDF($pdf, "Preset '$id' for type '$type' should generate a valid PDF");
            }
        }
    }
}
