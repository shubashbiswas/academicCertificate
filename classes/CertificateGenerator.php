<?php
/**
 * @file plugins/generic/academicCertificate/classes/CertificateGenerator.php
 *
 * Copyright (c) 2024
 * Distributed under the GNU GPL v3.
 *
 * @class CertificateGenerator
 * @ingroup plugins_generic_academicCertificate
 *
 * @brief Generates PDF certificates for reviewers
 */

namespace APP\plugins\generic\academicCertificate\classes;

use PKP\core\Core;
use PKP\db\DAORegistry;
use APP\facades\Repo;
use APP\core\Application;
use Exception;

require_once(__DIR__ . '/CertificateTemplatePresets.php');
require_once(__DIR__ . '/CertificateLayout.php');

class CertificateGenerator {

    /** @var bool Whether TCPDF has been loaded */
    private static $tcpdfLoaded = false;

    /**
     * Lazy-load TCPDF library on first use
     */
    private static function ensureTCPDF() {
        if (self::$tcpdfLoaded) {
            return;
        }

        // OJS 3.4+/3.3 compatibility: Get base directory
        if (class_exists('PKP\core\Core')) {
            $ojsBaseDir = Core::getBaseDir();
        } elseif (class_exists('Core')) {
            $ojsBaseDir = \Core::getBaseDir();
        } else {
            $ojsBaseDir = dirname(__FILE__, 6);
        }

        $tcpdfLocations = array(
            dirname(__FILE__, 2) . '/vendor/tecnickcom/tcpdf/tcpdf.php',
            $ojsBaseDir . '/lib/pkp/lib/vendor/tecnickcom/tcpdf/tcpdf.php',
            $ojsBaseDir . '/lib/pkp/lib/tcpdf/tcpdf.php',
        );

        foreach ($tcpdfLocations as $tcpdfPath) {
            if (file_exists($tcpdfPath)) {
                require_once($tcpdfPath);
                self::$tcpdfLoaded = true;
                return;
            }
        }

        throw new Exception(
            'TCPDF library not found. Please run "composer install" in the plugin directory, ' .
            'or ensure TCPDF is available in the OJS vendor directory.'
        );
    }

    /** @var ReviewAssignment */
    private $reviewAssignment;

    /** @var User */
    private $reviewer;

    /** @var Submission */
    private $submission;

    /** @var Context */
    private $context;

    /** @var Certificate */
    private $certificate;

    /** @var array */
    private $templateSettings;

    /** @var bool */
    private $previewMode = false;

    /** @var string|null Effective font for current PDF generation (may auto-switch to dejavusans for non-Latin text) */
    private $effectiveFont = null;

    /** @var string|null Current locale for localized data retrieval */
    private $locale = null;

    /** @var string Certificate type: reviewer, acceptance, editor */
    private $certificateType = Certificate::TYPE_REVIEWER;

    /** @var string|null Acceptance decision date for acceptance certificates */
    private $acceptanceDate = null;

    /** @var string|null Publication date for author certificates */
    private $publicationDate = null;

    /**
     * Constructor
     */
    public function __construct() {
        $this->templateSettings = array();
    }

    /**
     * Set review assignment
     * @param $reviewAssignment ReviewAssignment
     */
    public function setReviewAssignment($reviewAssignment) {
        $this->reviewAssignment = $reviewAssignment;

        // Load related objects - OJS 3.3 compatibility
        if (class_exists('APP\facades\Repo')) {
            $this->reviewer = \APP\facades\Repo::user()->get($reviewAssignment->getReviewerId());
            $this->submission = \APP\facades\Repo::submission()->get($reviewAssignment->getSubmissionId());
        } else {
            // OJS 3.3 fallback using DAOs
            $userDao = DAORegistry::getDAO('UserDAO');
            $this->reviewer = $userDao->getById($reviewAssignment->getReviewerId());
            $submissionDao = DAORegistry::getDAO('SubmissionDAO');
            $this->submission = $submissionDao->getById($reviewAssignment->getSubmissionId());
        }
    }

    /**
     * Set certificate
     * @param $certificate Certificate
     */
    public function setCertificate($certificate) {
        $this->certificate = $certificate;
        if ($certificate && method_exists($certificate, 'getCertificateType')) {
            $type = $certificate->getCertificateType();
            if ($type) {
                $this->certificateType = $type;
            }
        }
    }

    /**
     * Set context
     * @param $context Context
     */
    public function setContext($context) {
        $this->context = $context;
    }

    /**
     * Set template settings
     * @param $settings array
     */
    public function setTemplateSettings($settings) {
        $this->templateSettings = $settings;
    }

    /**
     * Set preview mode
     * @param $previewMode bool
     */
    public function setPreviewMode($previewMode) {
        $this->previewMode = $previewMode;
    }

    /**
     * Set locale for localized data retrieval.
     * When set, the generator prefers this locale for reviewer names,
     * submission titles, and journal names instead of relying on OJS's
     * internal locale detection (which may not reflect the user's session
     * locale, e.g. when OJS 3.5 URL-based routing has no locale prefix).
     * @param string|null $locale
     */
    public function setLocale($locale) {
        $this->locale = $locale;
    }

    /**
     * @param string $certificateType Certificate::TYPE_*
     */
    public function setCertificateType($certificateType) {
        $this->certificateType = $certificateType;
    }

    /**
     * @param string|null $acceptanceDate
     */
    public function setAcceptanceDate($acceptanceDate) {
        $this->acceptanceDate = $acceptanceDate;
    }

    /**
     * @param string|null $publicationDate
     */
    public function setPublicationDate($publicationDate) {
        $this->publicationDate = $publicationDate;
    }

    /**
     * Load recipient user by ID (editor / generic certificates).
     * @param int $userId
     */
    public function setRecipientUserById($userId) {
        $userId = (int) $userId;
        if ($userId < 1) {
            return;
        }
        if (class_exists('APP\facades\Repo')) {
            $this->reviewer = \APP\facades\Repo::user()->get($userId);
        } else {
            $userDao = DAORegistry::getDAO('UserDAO');
            $this->reviewer = $userDao->getById($userId);
        }
    }

    /**
     * Load submission by id (acceptance / editor certificates).
     * @param int $submissionId
     */
    public function setSubmissionById($submissionId) {
        if (class_exists('APP\facades\Repo')) {
            $this->submission = \APP\facades\Repo::submission()->get((int) $submissionId);
        } else {
            $submissionDao = DAORegistry::getDAO('SubmissionDAO');
            $this->submission = $submissionDao->getById((int) $submissionId);
        }
    }

    /**
     * Get the effective locale: explicit locale if set, else OJS detected locale.
     * @return string
     */
    private function getEffectiveLocale() {
        if ($this->locale) {
            return $this->locale;
        }
        // OJS 3.4+/3.5: PKP\facades\Locale (Laravel facade)
        if (class_exists('PKP\facades\Locale')) {
            try {
                $locale = \PKP\facades\Locale::getLocale();
                if ($locale) return $locale;
            } catch (\Throwable $e) {
                // ignore — facade not yet bootstrapped
            }
        }
        // OJS 3.3: AppLocale (global class)
        if (class_exists('AppLocale', false)) {
            $locale = \AppLocale::getLocale();
            if ($locale) return $locale;
        }
        try {
            $request = Application::get()->getRequest();
            if (method_exists($request, 'getLocale')) {
                $locale = $request->getLocale();
                if ($locale) return $locale;
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return 'en_US';
    }

    /**
     * Generate PDF certificate
     * @return string PDF content
     */
    public function generatePDF() {
        self::ensureTCPDF();

        // Create new PDF document (TCPDF is in global namespace)
        $orientation = $this->getTemplateSetting('pageOrientation', 'P');
        if (!in_array($orientation, array('P', 'L'))) {
            $orientation = 'P';
        }
        $pdf = new \TCPDF($orientation, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('OJS Reviewer Certificate Plugin');
        $pdf->SetAuthor($this->getContextName($this->context));
        $pdf->SetTitle(__('plugins.generic.academicCertificate.certificateTitle'));
        $pdf->SetSubject(__('plugins.generic.academicCertificate.certificateSubject'));

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(false); // Disable auto page break to keep everything on one page

        // Add a page
        $pdf->AddPage();

        // Draw premade vector template design when a preset is selected
        $this->applyPresetDesign($pdf);

        // Apply custom background image if set
        $this->applyBackground($pdf);

        // Apply template settings
        $this->applyTemplateSettings($pdf);

        // Generate certificate content
        $this->addCertificateContent($pdf);

        // Render optional signature and journal seal image overlays
        $this->renderOverlayImages($pdf);

        // Add QR code if enabled
        if ($this->getTemplateSetting('includeQRCode', false)) {
            $this->addQRCode($pdf);
        }

        // Output PDF as string
        return $pdf->Output('certificate.pdf', 'S');
    }

    /**
     * Apply background image to PDF
     * @param $pdf TCPDF
     */
    private function applyBackground($pdf) {
        $backgroundImage = $this->resolveBackgroundImagePath();

        if (!$backgroundImage) {
            return;
        }

        // Path traversal protection: validate the image is within allowed directory
        $realPath = $this->resolveSafeJournalAssetPath($backgroundImage);
        if (!$realPath) {
            error_log("AcademicCertificate: Background image path outside allowed directory");
            return;
        }

        if (file_exists($realPath)) {
            // Get page dimensions
            $pageWidth = $pdf->getPageWidth();
            $pageHeight = $pdf->getPageHeight();

            // Add background image
            try {
                $pdf->Image($realPath, 0, 0, $pageWidth, $pageHeight, '', '', '', false, 150, '', false, false, 0);
            } catch (\Throwable $e) {
                error_log("AcademicCertificate: Error adding background image: " . $e->getMessage());
            }
        }
    }

    /**
     * Resolve background image: type-specific override, then default for all types.
     *
     * @return string|null
     */
    private function resolveBackgroundImagePath() {
        $overrideKey = null;
        switch ($this->certificateType) {
            case Certificate::TYPE_ACCEPTANCE:
                $overrideKey = 'acceptanceBackgroundImage';
                break;
            case Certificate::TYPE_AUTHOR:
                $overrideKey = 'authorBackgroundImage';
                break;
            case Certificate::TYPE_EDITOR:
                $overrideKey = 'editorBackgroundImage';
                break;
            case Certificate::TYPE_REVIEWER:
            default:
                $overrideKey = 'reviewerBackgroundImage';
                break;
        }

        if ($overrideKey) {
            $override = $this->getTemplateSetting($overrideKey);
            if ($override) {
                return $override;
            }
        }

        return $this->getTemplateSetting('backgroundImage');
    }

    /**
     * Apply template settings to PDF
     * @param $pdf TCPDF
     */
    private function applyTemplateSettings($pdf) {
        // Set font — validate against whitelist, clamp size
        $allowedFonts = array('helvetica', 'times', 'courier', 'dejavusans');
        $fontFamily = $this->getTemplateSetting('fontFamily', 'dejavusans');
        if (!in_array($fontFamily, $allowedFonts)) {
            $fontFamily = 'dejavusans';
        }
        $fontSize = max(6, min(72, (int) $this->getTemplateSetting('fontSize', 12)));
        $pdf->SetFont($fontFamily, '', $fontSize);

        // Set text color — clamp to valid RGB range
        $colorR = max(0, min(255, (int) $this->getTemplateSetting('textColorR', 0)));
        $colorG = max(0, min(255, (int) $this->getTemplateSetting('textColorG', 0)));
        $colorB = max(0, min(255, (int) $this->getTemplateSetting('textColorB', 0)));
        $pdf->SetTextColor($colorR, $colorG, $colorB);
    }

    /**
     * Add certificate content to PDF
     * @param $pdf TCPDF
     */
    private function addCertificateContent($pdf) {
        // Get template variables
        $variables = $this->getTemplateVariables();

        // Auto-detect non-Latin characters (Cyrillic, CJK, Arabic, etc.) in template
        // variables. TCPDF core fonts (helvetica, times, courier) only support
        // Windows-1252 and render non-Latin chars as "??????". DejaVu Sans is the
        // only bundled Unicode font.
        $needsUnicodeFont = false;
        foreach ($variables as $value) {
            if ($this->containsNonLatin((string) $value)) {
                $needsUnicodeFont = true;
                break;
            }
        }

        $configuredFont = $this->getTemplateSetting('fontFamily', 'dejavusans');
        $unicodeFonts = array('dejavusans');
        $this->effectiveFont = ($needsUnicodeFont && !in_array($configuredFont, $unicodeFonts))
            ? 'dejavusans'
            : $configuredFont;

        // Get base font size from settings
        $baseFontSize = $this->getTemplateSetting('fontSize', 12);

        // Header text
        $headerText = $this->replaceVariables(
            $this->resolveTemplateText('headerText', 'Certificate of Recognition'),
            $variables
        );

        $bodyTemplate = $this->replaceVariables(
            $this->resolveBodyTemplate(),
            $variables
        );

        $footerText = $this->replaceVariables(
            $this->resolveTemplateText('footerText', ''),
            $variables
        );

        $layout = $this->getLayoutForCurrentType();
        $preset = $this->getActivePreset();

        $bodyR = max(0, min(255, (int) $this->getTemplateSetting('textColorR', 0)));
        $bodyG = max(0, min(255, (int) $this->getTemplateSetting('textColorG', 0)));
        $bodyB = max(0, min(255, (int) $this->getTemplateSetting('textColorB', 0)));

        if ($preset && isset($preset['accentColor'])) {
            $pdf->SetTextColor($preset['accentColor'][0], $preset['accentColor'][1], $preset['accentColor'][2]);
        }
        $pdf->SetFont($this->effectiveFont, 'B', round($baseFontSize * ($layout['header']['fontScale'] ?? 2.0)));
        $this->renderLayoutBlock($pdf, $headerText, $layout['header']);

        $pdf->SetTextColor($bodyR, $bodyG, $bodyB);
        $pdf->SetFont($this->effectiveFont, '', round($baseFontSize * ($layout['body']['fontScale'] ?? 1.167)));
        $this->renderLayoutBlock($pdf, $bodyTemplate, $layout['body'], true);

        if ($footerText) {
            $pdf->SetFont($this->effectiveFont, 'I', round($baseFontSize * ($layout['footer']['fontScale'] ?? 0.833)));
            $this->renderLayoutBlock($pdf, $footerText, $layout['footer'], true);
        }

        // Certificate code & number credential line + visible clickable verification URL
        if ($this->certificate || $this->previewMode) {
            $codeCfg = $layout['code'] ?? array();
            if (!isset($codeCfg['visible']) || $codeCfg['visible']) {
                $code = $this->previewMode ? 'PREVIEW12345' : $this->certificate->getCertificateCode();
                $certNumber = $this->previewMode
                    ? ('ACM-' . strtoupper(substr($this->certificateType ?: 'REV', 0, 3)) . '-' . date('Y') . '-000001')
                    : (string) $this->certificate->getCertificateNumber();
                $verifyUrl = (string) ($variables['verifyUrl'] ?? '');
                $codeText = $certNumber !== ''
                    ? ('No: ' . $certNumber . '  |  Code: ' . $code)
                    : ('Certificate Code: ' . $code);
                $pdf->SetFont($this->effectiveFont, '', round($baseFontSize * ($codeCfg['fontScale'] ?? 0.667)));
                $this->renderLayoutBlock($pdf, $codeText, $codeCfg, false, $verifyUrl);

                if ($verifyUrl !== '') {
                    $linkCfg = $codeCfg;
                    $linkCfg['y'] = min(93.5, (float) ($codeCfg['y'] ?? 88) + 2.4);
                    $linkCfg['w'] = max(62, (float) ($codeCfg['w'] ?? 52));
                    $linkSize = max(6, round($baseFontSize * (($codeCfg['fontScale'] ?? 0.667) * 0.85)));
                    $pdf->SetFont($this->effectiveFont, 'U', $linkSize);
                    $pdf->SetTextColor(29, 78, 216);
                    $this->renderLayoutBlock($pdf, 'Verify: ' . $verifyUrl, $linkCfg, false, $verifyUrl);
                    $pdf->SetTextColor($bodyR, $bodyG, $bodyB);
                }
            }
        }
    }

    /**
     * Resolve active premade preset definition if configured.
     *
     * @return array<string,mixed>|null
     */
    private function getActivePreset(): ?array {
        $presetKey = $this->getTemplateSetting('templatePreset', CertificateTemplatePresets::PRESET_CUSTOM);
        return CertificateTemplatePresets::getPreset($presetKey);
    }

    /**
     * Draw crisp vector frames, accent strips, shaded bands, and corner brackets
     * for premade templates directly in TCPDF.
     *
     * @param \TCPDF $pdf
     */
    private function applyPresetDesign($pdf): void {
        $preset = $this->getActivePreset();
        if (!$preset) {
            return;
        }

        $w = $pdf->getPageWidth();
        $h = $pdf->getPageHeight();
        $id = $preset['id'];
        $accent = $preset['accentColor'];
        $secondary = $preset['secondaryColor'];
        $canvas = $preset['canvasColor'];

        // Fill background tint if non-white
        if ($canvas !== array(255, 255, 255)) {
            $pdf->SetFillColor($canvas[0], $canvas[1], $canvas[2]);
            $pdf->Rect(0, 0, $w, $h, 'F');
        }

        if ($id === CertificateTemplatePresets::PRESET_CLASSIC) {
            // Architectural double-tier Navy + Antique Gold border with guilloche ticks & seal
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(1.8);
            $pdf->Rect(8, 8, $w - 16, $h - 16);

            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.45);
            $pdf->Rect(11.5, 11.5, $w - 23, $h - 23);

            // Fine inner security border
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.25);
            $pdf->Rect(13.5, 13.5, $w - 27, $h - 27);

            // Corner gold diamond rosettes & brackets
            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.7);
            $this->drawCornerBrackets($pdf, 15.5, 15.5, $w - 31, $h - 31, 10);
            $this->drawCornerRosettes($pdf, 15.5, 15.5, $w - 31, $h - 31, $secondary);

            // Ornamental diamond rule below header
            $this->drawDiamondRule($pdf, $w * 0.22, $w * 0.78, 51, $secondary);

            // Signature rules & centered vector gold rosette seal
            $this->drawSignatureLines($pdf, $w, $h * 0.785, $accent);
            $this->drawVectorSeal($pdf, $w * 0.46, $h * 0.765, 9.5, $secondary, $accent);
        } elseif ($id === CertificateTemplatePresets::PRESET_ACADEMIC) {
            // Heraldic University Press Diploma (Portrait): stepped corners + top crest + bottom seal
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(1.8);
            $pdf->Rect(8, 8, $w - 16, $h - 16);

            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.5);
            $pdf->Rect(11.5, 11.5, $w - 23, $h - 23);

            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.3);
            $pdf->Rect(14, 14, $w - 28, $h - 28);

            // Stepped gold corner squares
            $this->drawCornerRosettes($pdf, 11.5, 11.5, $w - 23, $h - 23, $secondary);

            // Top heraldic crest emblem above header
            $this->drawVectorSeal($pdf, $w / 2.0, 29, 8.5, $accent, $secondary);

            // Ornamental diamond rule below header
            $this->drawDiamondRule($pdf, $w * 0.18, $w * 0.82, 65, $secondary);

            // Bottom diploma seal & signature rule
            $this->drawSignatureLines($pdf, $w, $h * 0.77, $accent);
            $this->drawVectorSeal($pdf, $w * 0.43, $h * 0.745, 8.0, $secondary, $accent);
        } elseif ($id === CertificateTemplatePresets::PRESET_MODERN) {
            // Open-Access Geometric: two-tone left ribbon + subtle top-right geometric facet + crisp frame
            $pdf->SetFillColor(240, 253, 250);
            $pdf->Polygon(array($w * 0.58, 0, $w, 0, $w, $h * 0.42), 'F');

            // Two-tone vertical left ribbon (deep teal + bright mint-teal stripe)
            $pdf->SetFillColor($accent[0], $accent[1], $accent[2]);
            $pdf->Rect(0, 0, 12, $h, 'F');
            $pdf->SetFillColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->Rect(12, 0, 3.2, $h, 'F');

            // Clean geometric perimeter line
            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.45);
            $pdf->Line(15.2, 9, $w - 9, 9);
            $pdf->Line($w - 9, 9, $w - 9, $h - 9);
            $pdf->Line(15.2, $h - 9, $w - 9, $h - 9);

            // Top-left geometric kicker bar & header underline
            $pdf->SetFillColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->Rect($w * 0.13, 18, 22, 1.4, 'F');
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.75);
            $pdf->Line($w * 0.13, 47, $w * 0.82, 47);

            // Footer signature accent line
            $pdf->SetDrawColor(148, 163, 184);
            $pdf->SetLineWidth(0.35);
            $pdf->Line($w * 0.13, $h * 0.75, $w * 0.55, $h * 0.75);
        } elseif ($id === CertificateTemplatePresets::PRESET_MINIMAL) {
            // Swiss Editorial Monochrome: architectural double hairline + precision corner crop marks
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.4);
            $pdf->Rect(10, 10, $w - 20, $h - 20);

            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect(13, 13, $w - 26, $h - 26);

            // Corner registration / crop marks
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.55);
            $this->drawCornerBrackets($pdf, 7, 7, $w - 14, $h - 14, 5.5);

            // Clean typographic rules framing header & footer
            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.5);
            $pdf->Line($w * 0.36, 45, $w * 0.64, 45);
            $pdf->SetDrawColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->SetLineWidth(0.25);
            $pdf->Line($w * 0.15, $h * 0.75, $w * 0.76, $h * 0.75);
        } elseif ($id === CertificateTemplatePresets::PRESET_CORPORATE) {
            // Executive Ribbon: cool slate header/footer bands + royal cobalt L-frame + gold pinstripe + top-right ribbon emblem
            $gold = array(197, 155, 39);

            $pdf->SetFillColor($secondary[0], $secondary[1], $secondary[2]);
            $pdf->Rect(10, 0, $w - 10, $h * 0.23, 'F');
            $pdf->Rect(10, $h * 0.85, $w - 10, $h * 0.15, 'F');

            // Royal cobalt vertical left bar + top edge bar
            $pdf->SetFillColor($accent[0], $accent[1], $accent[2]);
            $pdf->Rect(0, 0, 10, $h, 'F');
            $pdf->Rect(10, 0, $w - 10, 4.5, 'F');

            // Executive gold pinstripe separating header band
            $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
            $pdf->SetLineWidth(0.8);
            $pdf->Line(10, $h * 0.23, $w, $h * 0.23);

            $pdf->SetDrawColor($accent[0], $accent[1], $accent[2]);
            $pdf->SetLineWidth(0.4);
            $pdf->Line(10, $h * 0.85, $w, $h * 0.85);

            // Top-right executive ribbon & seal medallion
            $this->drawExecutiveRibbon($pdf, $w - 28, 4.5, $accent, $gold);
        }
    }

    /**
     * Draw small rotated diamond rosettes at the four corners of a frame.
     *
     * @param \TCPDF $pdf
     * @param array<int,int> $color
     */
    private function drawCornerRosettes($pdf, float $x, float $y, float $w, float $h, array $color): void {
        $r = 2.0;
        $corners = array(
            array($x, $y),
            array($x + $w, $y),
            array($x, $y + $h),
            array($x + $w, $y + $h),
        );
        $pdf->SetFillColor($color[0], $color[1], $color[2]);
        foreach ($corners as list($cx, $cy)) {
            $pdf->Polygon(array(
                $cx, $cy - $r,
                $cx + $r, $cy,
                $cx, $cy + $r,
                $cx - $r, $cy,
            ), 'F');
        }
    }

    /**
     * Draw a geometric scalloped vector seal/crest at (cx, cy).
     *
     * @param \TCPDF $pdf
     * @param array<int,int> $outerColor
     * @param array<int,int> $innerColor
     */
    private function drawVectorSeal($pdf, float $cx, float $cy, float $radius, array $outerColor, array $innerColor): void {
        // Scalloped 16-point rosette star
        $points = array();
        $teeth = 16;
        for ($i = 0; $i < $teeth * 2; $i++) {
            $angle = ($i * M_PI) / $teeth;
            $r = ($i % 2 === 0) ? $radius : ($radius * 0.82);
            $points[] = $cx + cos($angle) * $r;
            $points[] = $cy + sin($angle) * $r;
        }
        $pdf->SetFillColor($outerColor[0], $outerColor[1], $outerColor[2]);
        $pdf->Polygon($points, 'F');

        // Crisp concentric rings inside seal
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetLineWidth(0.35);
        $pdf->Circle($cx, $cy, $radius * 0.66, 0, 360, 'D');

        $pdf->SetFillColor($innerColor[0], $innerColor[1], $innerColor[2]);
        $pdf->Circle($cx, $cy, $radius * 0.50, 0, 360, 'F');

        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetLineWidth(0.25);
        $pdf->Circle($cx, $cy, $radius * 0.36, 0, 360, 'D');
    }

    /**
     * Draw left and right signature baseline rules above the footer text.
     *
     * @param \TCPDF $pdf
     * @param array<int,int> $color
     */
    private function drawSignatureLines($pdf, float $pageW, float $y, array $color): void {
        $pdf->SetDrawColor($color[0], $color[1], $color[2]);
        $pdf->SetLineWidth(0.35);
        $pdf->Line($pageW * 0.14, $y, $pageW * 0.35, $y);
        $pdf->Line($pageW * 0.58, $y, $pageW * 0.79, $y);
    }

    /**
     * Draw an executive ribbon & medallion emblem for the Corporate preset.
     *
     * @param \TCPDF $pdf
     * @param array<int,int> $primary
     * @param array<int,int> $gold
     */
    private function drawExecutiveRibbon($pdf, float $cx, float $topY, array $primary, array $gold): void {
        // Two-tail ribbon banner
        $pdf->SetFillColor($primary[0], $primary[1], $primary[2]);
        $pdf->Polygon(array(
            $cx - 6.5, $topY,
            $cx + 6.5, $topY,
            $cx + 6.5, $topY + 26,
            $cx, $topY + 21,
            $cx - 6.5, $topY + 26,
        ), 'F');

        // Gold vertical trim stripes on ribbon
        $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
        $pdf->SetLineWidth(0.45);
        $pdf->Line($cx - 4.8, $topY, $cx - 4.8, $topY + 23.5);
        $pdf->Line($cx + 4.8, $topY, $cx + 4.8, $topY + 23.5);

        // Centered gold medallion
        $this->drawVectorSeal($pdf, $cx, $topY + 11.5, 6.2, $gold, $primary);
    }

    /**
     * Draw L-shaped corner brackets inside a rectangle.
     *
     * @param \TCPDF $pdf
     */
    private function drawCornerBrackets($pdf, float $x, float $y, float $w, float $h, float $len): void {
        // Top-left
        $pdf->Line($x, $y, $x + $len, $y);
        $pdf->Line($x, $y, $x, $y + $len);
        // Top-right
        $pdf->Line($x + $w - $len, $y, $x + $w, $y);
        $pdf->Line($x + $w, $y, $x + $w, $y + $len);
        // Bottom-left
        $pdf->Line($x, $y + $h, $x + $len, $y + $h);
        $pdf->Line($x, $y + $h - $len, $x, $y + $h);
        // Bottom-right
        $pdf->Line($x + $w - $len, $y + $h, $x + $w, $y + $h);
        $pdf->Line($x + $w, $y + $h - $len, $x + $w, $y + $h);
    }

    /**
     * Draw a horizontal rule with a centered diamond ornament.
     *
     * @param \TCPDF $pdf
     * @param array<int,int> $color
     */
    private function drawDiamondRule($pdf, float $x1, float $x2, float $y, array $color): void {
        $midX = ($x1 + $x2) / 2.0;
        $d = 2.0;
        $pdf->SetDrawColor($color[0], $color[1], $color[2]);
        $pdf->SetFillColor($color[0], $color[1], $color[2]);
        $pdf->SetLineWidth(0.4);
        $pdf->Line($x1, $y, $midX - 4, $y);
        $pdf->Line($midX + 4, $y, $x2, $y);
        $pdf->Polygon(array(
            $midX, $y - $d,
            $midX + $d, $y,
            $midX, $y + $d,
            $midX - $d, $y,
        ), 'F');
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function getLayoutForCurrentType() {
        $map = array(
            Certificate::TYPE_REVIEWER => 'layoutReviewer',
            Certificate::TYPE_ACCEPTANCE => 'layoutAcceptance',
            Certificate::TYPE_AUTHOR => 'layoutAuthor',
            Certificate::TYPE_EDITOR => 'layoutEditor',
        );
        $key = $map[$this->certificateType] ?? 'layoutReviewer';
        return CertificateLayout::parse($this->getTemplateSetting($key));
    }

    /**
     * @param \TCPDF $pdf
     * @param string $text
     * @param array<string,mixed> $cfg
     * @param bool $multiline
     */
    private function renderLayoutBlock($pdf, $text, $cfg, $multiline = false, string $linkUrl = '') {
        if ($text === '' || $text === null) {
            return;
        }
        $pageW = $pdf->getPageWidth();
        $pageH = $pdf->getPageHeight();
        $x = CertificateLayout::percentToUnits($pageW, $cfg['x'] ?? 10);
        $y = CertificateLayout::percentToUnits($pageH, $cfg['y'] ?? 10);
        $w = CertificateLayout::percentToUnits($pageW, $cfg['w'] ?? 80);
        $align = CertificateLayout::normalizeAlign($cfg['align'] ?? 'C');
        $pdf->SetXY($x, $y);
        if ($multiline) {
            $pdf->MultiCell($w, 0, $text, 0, $align, false, 1, $x, $y, true);
        } else {
            $pdf->Cell($w, 0, $text, 0, 0, $align, false, $linkUrl);
        }
    }

    /**
     * Add QR code to PDF
     * @param $pdf TCPDF
     */
    private function addQRCode($pdf) {
        // Build verification URL manually to avoid component router context issues
        $request = Application::get()->getRequest();
        $contextPath = $this->context ? $this->context->getPath() : 'index';

        // Determine verification code
        if ($this->previewMode) {
            $code = 'PREVIEW12345';
        } else {
            if (!$this->certificate) {
                return;
            }
            $code = $this->certificate->getCertificateCode();
        }

        // Build full verification URL manually
        // We can't use $request->url() here because it may be called from component router context
        // which requires path to be null, but we need to specify the page/op
        $baseUrl = $request->getBaseUrl();
        $verificationUrl = $baseUrl . '/index.php/' . $contextPath . '/certificate/verify/' . $code;


        // Position QR code from layout['qr'] if configured, else bottom-right corner
        $pageWidth = $pdf->getPageWidth();
        $pageHeight = $pdf->getPageHeight();
        $layout = $this->getLayoutForCurrentType();
        $qrCfg = $layout['qr'] ?? array();

        if (isset($qrCfg['visible']) && !$qrCfg['visible']) {
            return;
        }

        if (isset($qrCfg['x'], $qrCfg['y'], $qrCfg['w'])) {
            $qrSize = max(16, min(55, CertificateLayout::percentToUnits($pageWidth, (float) $qrCfg['w'])));
            $qrX = max(5, min($pageWidth - $qrSize - 5, CertificateLayout::percentToUnits($pageWidth, (float) $qrCfg['x'])));
            $qrY = max(5, min($pageHeight - $qrSize - 8, CertificateLayout::percentToUnits($pageHeight, (float) $qrCfg['y'])));
        } else {
            $qrSize = 30;
            $margin = 10;
            $qrX = $pageWidth - $qrSize - $margin;
            $qrY = $pageHeight - $qrSize - $margin - 5;
        }

        $pdf->write2DBarcode(
            $verificationUrl,
            'QRCODE,H',
            $qrX,
            $qrY,
            $qrSize,
            $qrSize,
            array(),
            'N'
        );
        // Make QR code area directly clickable inside PDF viewers
        $pdf->Link($qrX, $qrY, $qrSize, $qrSize, $verificationUrl);

        // Add verification URL text
        // Use proportional font size for QR code label
        $baseFontSize = $this->getTemplateSetting('fontSize', 12);
        $qrLabelSize = round($baseFontSize * 0.5);     // 0.5x base (default: 6)

        $labelY = $qrY + $qrSize + 1.5;
        $labelWidth = max(40, $qrSize + 16);
        $labelX = max(2, min($pageWidth - $labelWidth - 2, $qrX - (($labelWidth - $qrSize) / 2)));
        $pdf->SetXY($labelX, $labelY);
        $pdf->SetFont($this->effectiveFont ?: $pdf->getFontFamily(), '', $qrLabelSize);
        $pdf->Cell($labelWidth, 3, 'Scan or click to verify', 0, 0, 'C', false, $verificationUrl);
    }

    /**
     * Get template variables for replacement
     * @return array
     */
    private function getTemplateVariables() {
        $variables = array();

        // If in preview mode, use sample data
        if ($this->previewMode) {
            $variables['reviewerName'] = 'Dr. Jane Smith';
            $variables['recipientName'] = 'Dr. Jane Smith';
            $variables['reviewerFirstName'] = 'Jane';
            $variables['reviewerLastName'] = 'Smith';
            $variables['affiliation'] = 'Department of Computer Science, University of Oxford';
            $variables['country'] = 'United Kingdom';
            $variables['orcid'] = '0000-0002-1825-0097';
            $variables['orcidUrl'] = 'https://orcid.org/0000-0002-1825-0097';
            $variables['roleType'] = 'Section Editor';
            $variables['submissionTitle'] = 'Sample Article Title: A Study on Research Methods';
            $variables['articleTitle'] = $variables['submissionTitle'];
            $variables['authors'] = 'Dr. Alice Johnson, Prof. Bob Williams';
            $variables['authorName'] = 'Dr. Alice Johnson';
            $variables['correspondingAuthor'] = 'Dr. Alice Johnson';
            $variables['submissionId'] = '12345';
            $variables['sectionName'] = 'Original Research Articles';
            $variables['doi'] = '10.1234/jos.2026.12345';
            $variables['doiUrl'] = 'https://doi.org/10.1234/jos.2026.12345';
            $variables['issueDetails'] = 'Vol. 14, No. 2 (' . date('Y') . ')';
            $variables['pages'] = '112-128';
            $variables['reviewRound'] = 'Round 1';
            $variables['reviewCount'] = '5';
            $variables['reviewDate'] = date('F j, Y');
            $variables['reviewYear'] = date('Y');
            $variables['acceptanceDate'] = date('F j, Y');
            $variables['publicationDate'] = date('F j, Y');
            $variables['publicationYear'] = date('Y');
            $variables['certificateCode'] = 'PREVIEW12345';
            $variables['certificateNumber'] = 'ACM-REV-' . date('Y') . '-000001';
            $variables['dateIssued'] = date('F j, Y');

            if ($this->context) {
                $variables['journalName'] = $this->getContextName($this->context);
                $variables['journalAcronym'] = $this->getContextAcronym($this->context);
                $variables['journalIssn'] = $this->getContextIssn($this->context) ?: '2410-1234';
                $variables['publisher'] = $this->getContextPublisher($this->context) ?: 'Academic Publishing Press';
                $variables['journalUrl'] = $this->getContextUrl($this->context);
            } else {
                $variables['journalName'] = 'Sample Journal Name';
                $variables['journalAcronym'] = 'SJN';
                $variables['journalIssn'] = '2410-1234';
                $variables['publisher'] = 'Academic Publishing Press';
                $variables['journalUrl'] = 'https://journal.example.org';
            }
            $variables['articleUrl'] = rtrim($variables['journalUrl'], '/') . '/article/view/12345';
            $variables['verifyUrl'] = rtrim($variables['journalUrl'], '/') . '/certificate/verify/PREVIEW12345';
        } else {
            // Use real data
            // Reviewer information
            if ($this->reviewer) {
                // OJS 3.5 compatibility: Use helper methods with fallbacks
                $variables['reviewerFirstName'] = $this->getReviewerGivenName($this->reviewer);
                $variables['reviewerLastName'] = $this->getReviewerFamilyName($this->reviewer);

                // OJS 3.3 locale fix: getFullName() may return empty when names are
                // stored under a different locale (e.g., 'en' vs 'en_US'). Fall back
                // to constructing the name from given+family, then to direct DB query.
                $fullName = $this->reviewer->getFullName();
                if (empty(trim($fullName))) {
                    $fullName = trim($variables['reviewerFirstName'] . ' ' . $variables['reviewerLastName']);
                }
                if (empty(trim($fullName))) {
                    $fullName = $this->getReviewerNameFromDB($this->reviewer->getId());
                }
                $variables['reviewerName'] = $fullName;

                // Also fill in first/last from DB if they were empty
                if (empty($variables['reviewerFirstName']) || empty($variables['reviewerLastName'])) {
                    $dbNames = $this->getReviewerNamesFromDB($this->reviewer->getId());
                    if (empty($variables['reviewerFirstName']) && !empty($dbNames['givenName'])) {
                        $variables['reviewerFirstName'] = $dbNames['givenName'];
                    }
                    if (empty($variables['reviewerLastName']) && !empty($dbNames['familyName'])) {
                        $variables['reviewerLastName'] = $dbNames['familyName'];
                    }
                    // Rebuild full name if it was empty and we got DB names
                    if (empty(trim($variables['reviewerName']))) {
                        $variables['reviewerName'] = trim($dbNames['givenName'] . ' ' . $dbNames['familyName']);
                    }
                }
                $variables['recipientName'] = $variables['reviewerName'];
                $variables['orcid'] = $this->getUserOrcid($this->reviewer);
                $variables['orcidUrl'] = $this->formatOrcidUrl($variables['orcid']);
                $variables['affiliation'] = $this->getUserAffiliation($this->reviewer);
                $variables['country'] = method_exists($this->reviewer, 'getCountry') ? (string) $this->reviewer->getCountry() : '';
            }

            // Submission information - OJS 3.5 compatibility
            if ($this->submission) {
                $variables['submissionTitle'] = $this->getSubmissionTitle($this->submission);
                $variables['submissionId'] = $this->submission->getId();

                // OJS 3.3 locale fallback for submission title
                if (empty($variables['submissionTitle']) && $this->reviewAssignment) {
                    $variables['submissionTitle'] = $this->getSubmissionTitleFromDB(
                        $this->reviewAssignment->getSubmissionId()
                    );
                }
                if (empty($variables['submissionTitle'])) {
                    $variables['submissionTitle'] = $this->getSubmissionTitleFromDB(
                        (int) $this->submission->getId()
                    );
                }

                if ($this->certificateType === Certificate::TYPE_ACCEPTANCE
                    || $this->certificateType === Certificate::TYPE_AUTHOR) {
                    $variables['articleTitle'] = $variables['submissionTitle'];
                    $authorData = $this->getAuthorsForSubmission((int) $this->submission->getId());
                    $variables['authors'] = $authorData['authors'];
                    $variables['authorName'] = $authorData['authorName'];
                    $variables['correspondingAuthor'] = $authorData['correspondingAuthor'];
                }

                if ($this->certificateType === Certificate::TYPE_ACCEPTANCE) {
                    $acceptanceDate = $this->acceptanceDate ?: ($this->certificate ? $this->certificate->getDateIssued() : null);
                    if ($acceptanceDate) {
                        $variables['acceptanceDate'] = date('F j, Y', strtotime($acceptanceDate));
                    }
                }

                if ($this->certificateType === Certificate::TYPE_AUTHOR) {
                    $publicationDate = $this->publicationDate ?: ($this->certificate ? $this->certificate->getDateIssued() : null);
                    if ($publicationDate) {
                        $variables['publicationDate'] = date('F j, Y', strtotime($publicationDate));
                        $variables['publicationYear'] = date('Y', strtotime($publicationDate));
                    }
                }

                $pubMeta = $this->getPublicationMetadata((int) $this->submission->getId());
                $variables['sectionName'] = $pubMeta['sectionName'];
                $variables['doi'] = $pubMeta['doi'];
                $variables['doiUrl'] = $this->formatDoiUrl($pubMeta['doi']);
                $variables['issueDetails'] = $pubMeta['issueDetails'];
                $variables['pages'] = $pubMeta['pages'];
                $articleSlug = $pubMeta['urlPath'] !== '' ? $pubMeta['urlPath'] : (string) $this->submission->getId();
                if ($this->context) {
                    $jUrl = $this->getContextUrl($this->context);
                    if ($jUrl !== '' && $articleSlug !== '') {
                        $variables['articleUrl'] = rtrim($jUrl, '/') . '/article/view/' . $articleSlug;
                    }
                }
            }

            // Context information
            if ($this->context) {
                $variables['journalName'] = $this->getContextName($this->context);
                $variables['journalAcronym'] = $this->getContextAcronym($this->context);
                $variables['journalIssn'] = $this->getContextIssn($this->context);
                $variables['publisher'] = $this->getContextPublisher($this->context);
                $variables['journalUrl'] = $this->getContextUrl($this->context);
            }


            // Review information
            if ($this->reviewAssignment) {
                $dateCompleted = $this->reviewAssignment->getDateCompleted();
                if ($dateCompleted) {
                    $variables['reviewDate'] = date('F j, Y', strtotime($dateCompleted));
                    $variables['reviewYear'] = date('Y', strtotime($dateCompleted));
                }
                if (method_exists($this->reviewAssignment, 'getRound') && $this->reviewAssignment->getRound()) {
                    $variables['reviewRound'] = 'Round ' . (int) $this->reviewAssignment->getRound();
                }
                if ($this->reviewer && $this->context) {
                    $variables['reviewCount'] = (string) $this->getCompletedReviewCount(
                        (int) $this->reviewer->getId(),
                        (int) $this->context->getId()
                    );
                }
            }

            // Certificate information
            if ($this->certificate) {
                $variables['certificateCode'] = $this->certificate->getCertificateCode();
                if ($this->certificate->getCertificateNumber()) {
                    $variables['certificateNumber'] = $this->certificate->getCertificateNumber();
                }
                if ($this->certificate->getRoleType()) {
                    $variables['roleType'] = $this->certificate->getRoleType();
                }
                $variables['dateIssued'] = date('F j, Y', strtotime($this->certificate->getDateIssued()));
                if (!empty($variables['journalUrl']) && !empty($variables['certificateCode'])) {
                    $variables['verifyUrl'] = rtrim($variables['journalUrl'], '/') . '/certificate/verify/' . $variables['certificateCode'];
                }
            }
        }

        // Current date (always set)
        $variables['currentDate'] = date('F j, Y');
        $variables['currentYear'] = date('Y');

        return $variables;
    }

    /**
     * Replace variables in template text (supports {{?var}}...{{/var}} optional blocks).
     * @param $text string
     * @param $variables array
     * @return string
     */
    private function replaceVariables($text, $variables) {
        $text = (string) $text;
        $maxPasses = 3;
        while ($maxPasses-- > 0 && strpos($text, '{{?') !== false) {
            $next = preg_replace_callback(
                '/\{\{\?([a-zA-Z0-9_]+)\}\}(.*?)\{\{\/\1\}\}/s',
                function ($matches) use ($variables) {
                    $key = $matches[1];
                    $val = isset($variables[$key]) ? trim((string) $variables[$key]) : '';
                    return $val !== '' ? $matches[2] : '';
                },
                $text
            );
            if ($next === null || $next === $text) {
                break;
            }
            $text = $next;
        }

        foreach ($variables as $key => $value) {
            $text = str_replace('{{$' . $key . '}}', (string) $value, $text);
            $text = str_replace('{$' . $key . '}', (string) $value, $text);
        }

        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim((string) $text);
    }

    /**
     * Get template setting
     * @param $key string
     * @param $default mixed
     * @return mixed
     */
    private function getTemplateSetting($key, $default = null) {
        return isset($this->templateSettings[$key]) ? $this->templateSettings[$key] : $default;
    }

    /**
     * Check if text contains non-Latin characters requiring a Unicode font.
     * TCPDF core fonts (helvetica, times, courier) only support Windows-1252.
     * @param string $text
     * @return bool
     */
    private function containsNonLatin($text) {
        if (empty($text)) {
            return false;
        }
        return (bool) preg_match('/[^\x00-\x7F]/', $text);
    }

    /**
     * Get default body template
     * @return string
     */
    public static function getDefaultBodyTemplate() {
        return 'This certificate is awarded to' . "\n\n" .
               '{{$reviewerName}}' . "\n\n" .
               'In recognition of their valuable contribution as a peer reviewer for' . "\n\n" .
               '{{$journalName}}' . "\n\n" .
               'Review completed on {{$reviewDate}}' . "\n\n" .
               'Manuscript: {{$submissionTitle}}';
    }

    /**
     * Default acceptance certificate body template.
     * @return string
     */
    public static function getDefaultAcceptanceBodyTemplate() {
        return 'This document certifies that the article titled "{{$articleTitle}}" by {{$authors}} has been accepted for publication in {{$journalName}}.' . "\n\n" .
               'Acceptance date: {{$acceptanceDate}}';
    }

    /**
     * Default author publication certificate body template.
     * @return string
     */
    public static function getDefaultAuthorBodyTemplate() {
        return 'This certificate confirms that the article titled "{{$articleTitle}}" by {{$authors}} has been published in {{$journalName}}.' . "\n\n" .
               'Publication date: {{$publicationDate}}';
    }

    /**
     * Default editorial certificate body template.
     * @return string
     */
    public static function getDefaultEditorBodyTemplate() {
        return 'This is to certify that {{$reviewerName}} has served as an editor for {{$journalName}}.' . "\n\n" .
               'Date: {{$currentDate}}';
    }

    /**
     * @param string $baseKey e.g. headerText, footerText
     * @param string $default
     * @return string
     */
    private function resolveTemplateText($baseKey, $default) {
        if ($this->certificateType === Certificate::TYPE_ACCEPTANCE) {
            $typedKeys = array(
                'headerText' => 'acceptanceHeaderText',
                'footerText' => 'acceptanceFooterText',
            );
            if (isset($typedKeys[$baseKey])) {
                $typed = $this->getTemplateSetting($typedKeys[$baseKey]);
                if ($typed) {
                    return $typed;
                }
            }
            if ($baseKey === 'headerText') {
                return __('plugins.generic.academicCertificate.acceptance.defaultHeader');
            }
        }

        if ($this->certificateType === Certificate::TYPE_AUTHOR) {
            $typedKeys = array(
                'headerText' => 'authorHeaderText',
                'footerText' => 'authorFooterText',
            );
            if (isset($typedKeys[$baseKey])) {
                $typed = $this->getTemplateSetting($typedKeys[$baseKey]);
                if ($typed) {
                    return $typed;
                }
            }
            if ($baseKey === 'headerText') {
                return __('plugins.generic.academicCertificate.author.defaultHeader');
            }
        }

        if ($this->certificateType === Certificate::TYPE_EDITOR) {
            $typedKeys = array(
                'headerText' => 'editorHeaderText',
                'footerText' => 'editorFooterText',
            );
            if (isset($typedKeys[$baseKey])) {
                $typed = $this->getTemplateSetting($typedKeys[$baseKey]);
                if ($typed) {
                    return $typed;
                }
            }
            if ($baseKey === 'headerText') {
                return __('plugins.generic.academicCertificate.editor.defaultHeader');
            }
        }
        $value = $this->getTemplateSetting($baseKey);
        return $value !== null && $value !== '' ? $value : $default;
    }

    /**
     * @return string
     */
    private function resolveBodyTemplate() {
        if ($this->certificateType === Certificate::TYPE_ACCEPTANCE) {
            $body = $this->getTemplateSetting('acceptanceBodyTemplate');
            if ($body) {
                return $body;
            }
            return self::getDefaultAcceptanceBodyTemplate();
        }
        if ($this->certificateType === Certificate::TYPE_AUTHOR) {
            $body = $this->getTemplateSetting('authorBodyTemplate');
            if ($body) {
                return $body;
            }
            return self::getDefaultAuthorBodyTemplate();
        }
        if ($this->certificateType === Certificate::TYPE_EDITOR) {
            $body = $this->getTemplateSetting('editorBodyTemplate');
            if ($body) {
                return $body;
            }
            return self::getDefaultEditorBodyTemplate();
        }
        return $this->getTemplateSetting('bodyTemplate', self::getDefaultBodyTemplate());
    }

    /**
     * @param int $submissionId
     * @return array{authors: string, authorName: string, correspondingAuthor: string}
     */
    private function getAuthorsForSubmission($submissionId) {
        $result = array(
            'authors' => '',
            'authorName' => '',
            'correspondingAuthor' => '',
        );

        $dao = CertificateDAO::getRegistered();
        if (!$dao) {
            return $result;
        }

        $locale = $this->getEffectiveLocale();
        try {
            $rows = $dao->retrieve(
                'SELECT a.author_id, a.email, a.seq,
                        (SELECT setting_value FROM author_settings
                         WHERE author_id = a.author_id AND setting_name = ? AND setting_value != \'\'
                         ORDER BY CASE WHEN locale = ? THEN 0 ELSE 1 END, locale LIMIT 1) AS given_name,
                        (SELECT setting_value FROM author_settings
                         WHERE author_id = a.author_id AND setting_name = ? AND setting_value != \'\'
                         ORDER BY CASE WHEN locale = ? THEN 0 ELSE 1 END, locale LIMIT 1) AS family_name
                 FROM authors a
                 INNER JOIN publications p ON a.publication_id = p.publication_id
                 INNER JOIN submissions s ON s.current_publication_id = p.publication_id
                 WHERE s.submission_id = ?
                 ORDER BY a.seq ASC',
                array('givenName', $locale, 'familyName', $locale, (int) $submissionId)
            );

            $names = array();
            foreach ($rows as $row) {
                $row = (array) $row;
                $name = trim(($row['given_name'] ?? '') . ' ' . ($row['family_name'] ?? ''));
                if ($name === '' && !empty($row['email'])) {
                    $name = $row['email'];
                }
                if ($name !== '') {
                    $names[] = $name;
                }
            }

            if (!empty($names)) {
                $result['authors'] = implode(', ', $names);
                $result['authorName'] = $names[0];
                $result['correspondingAuthor'] = $names[0];
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: getAuthorsForSubmission failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Get submission title with OJS version compatibility
     * OJS 3.5 removed getLocalizedTitle() from Submission - must use Publication
     * @param $submission Submission
     * @return string
     */
    private function getSubmissionTitle($submission) {
        if (!$submission) {
            return '';
        }

        $locale = $this->getEffectiveLocale();
        $title = '';

        // OJS 3.5+: Use getCurrentPublication()->getLocalizedTitle()
        if (method_exists($submission, 'getCurrentPublication')) {
            $publication = $submission->getCurrentPublication();
            if ($publication) {
                // Try locale-specific title first via getLocalizedData
                if (method_exists($publication, 'getLocalizedData')) {
                    $title = $publication->getLocalizedData('title', $locale);
                }
                // Fallback to getLocalizedTitle (uses OJS internal locale)
                if (empty($title) && method_exists($publication, 'getLocalizedTitle')) {
                    $title = $publication->getLocalizedTitle();
                } elseif (empty($title) && method_exists($publication, 'getLocalizedFullTitle')) {
                    $title = $publication->getLocalizedFullTitle();
                }
            }
        }

        // OJS 3.3/3.4: Direct method on Submission
        if (empty($title) && method_exists($submission, 'getLocalizedTitle')) {
            $title = $submission->getLocalizedTitle();
        }

        // OJS 3.5+ supports HTML markup in titles — strip for PDF plain text
        return strip_tags($title);
    }

    /**
     * Call the first available method on an object (OJS version compatibility helper).
     * @param $obj object
     * @param $methodCalls array of [methodName, argsArray] pairs
     * @return mixed
     */
    private function callFirstAvailable($obj, $methodCalls) {
        if (!$obj) return '';
        foreach ($methodCalls as list($method, $args)) {
            if (method_exists($obj, $method)) {
                return $obj->$method(...$args);
            }
        }
        return '';
    }

    private function getReviewerGivenName($user) {
        $locale = $this->getEffectiveLocale();
        // Try locale-specific name first
        if (method_exists($user, 'getGivenName')) {
            $name = $user->getGivenName($locale);
            if (!empty($name)) return $name;
        }
        return $this->callFirstAvailable($user, [
            ['getLocalizedGivenName', []],
            ['getGivenName', [null]],
        ]);
    }

    private function getReviewerFamilyName($user) {
        $locale = $this->getEffectiveLocale();
        if (method_exists($user, 'getFamilyName')) {
            $name = $user->getFamilyName($locale);
            if (!empty($name)) return $name;
        }
        return $this->callFirstAvailable($user, [
            ['getLocalizedFamilyName', []],
            ['getFamilyName', [null]],
        ]);
    }

    private function getContextName($context) {
        $locale = $this->getEffectiveLocale();
        // Try locale-specific context name first
        if (method_exists($context, 'getName')) {
            $name = $context->getName($locale);
            if (!empty($name)) return $name;
        }
        return $this->callFirstAvailable($context, [
            ['getLocalizedName', []],
            ['getName', [null]],
        ]);
    }

    private function getContextAcronym($context) {
        if (!$context) return '';
        if (method_exists($context, 'getLocalizedData')) {
            $acronym = $context->getLocalizedData('acronym');
            if ($acronym) return $acronym;
        }
        return method_exists($context, 'getAcronym') ? ($context->getAcronym(null) ?: '') : '';
    }

    /**
     * Get reviewer full name directly from database, ignoring locale.
     * Fallback for OJS 3.3 where locale mismatch ('en' vs 'en_US') can
     * cause getFullName() to return empty.
     * @param int $userId
     * @return string
     */
    private function getReviewerNameFromDB($userId) {
        $names = $this->getReviewerNamesFromDB($userId);
        return trim($names['givenName'] . ' ' . $names['familyName']);
    }

    /**
     * Get reviewer given/family name directly from database, any locale.
     * @param int $userId
     * @return array ['givenName' => string, 'familyName' => string]
     */
    private function getReviewerNamesFromDB($userId) {
        $result = array('givenName' => '', 'familyName' => '');
        try {
            $certificateDao = CertificateDAO::getRegistered();
            if (!$certificateDao) {
                return $result;
            }
            $locale = $this->getEffectiveLocale();
            $rows = $certificateDao->retrieve(
                'SELECT setting_name, setting_value FROM user_settings ' .
                'WHERE user_id = ? AND setting_name IN (?, ?) AND setting_value IS NOT NULL AND setting_value != ? ' .
                'ORDER BY CASE WHEN locale = ? THEN 0 ELSE 1 END, locale LIMIT 2',
                array((int) $userId, 'givenName', 'familyName', '', $locale)
            );
            foreach ($rows as $row) {
                $row = (array) $row;
                if ($row['setting_name'] === 'givenName' && empty($result['givenName'])) {
                    $result['givenName'] = $row['setting_value'];
                }
                if ($row['setting_name'] === 'familyName' && empty($result['familyName'])) {
                    $result['familyName'] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: DB name fallback failed: ' . $e->getMessage());
        }
        return $result;
    }

    /**
     * Get submission title directly from database, ignoring locale.
     * Fallback for OJS 3.3 where locale mismatch can cause empty titles.
     * @param int $submissionId
     * @return string
     */
    private function getSubmissionTitleFromDB($submissionId) {
        try {
            $certificateDao = CertificateDAO::getRegistered();
            if (!$certificateDao) {
                return '';
            }
            $locale = $this->getEffectiveLocale();
            $rows = $certificateDao->retrieve(
                'SELECT ps.setting_value FROM publication_settings ps ' .
                'JOIN publications p ON p.publication_id = ps.publication_id ' .
                'WHERE p.submission_id = ? AND ps.setting_name = ? ' .
                'AND ps.setting_value IS NOT NULL AND ps.setting_value != ? ' .
                'ORDER BY CASE WHEN ps.locale = ? THEN 0 ELSE 1 END, ps.locale LIMIT 1',
                array((int) $submissionId, 'title', '', $locale)
            );
            foreach ($rows as $row) {
                $row = (array) $row;
                return strip_tags($row['setting_value']);
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: DB title fallback failed: ' . $e->getMessage());
        }
        return '';
    }

    /**
     * Validate that an uploaded asset path stays within OJS files/journals/.
     */
    private function resolveSafeJournalAssetPath(?string $path): ?string {
        if (!$path) {
            return null;
        }
        if (class_exists('PKP\core\Core')) {
            $baseDir = \PKP\core\Core::getBaseDir();
        } elseif (class_exists('Core')) {
            $baseDir = \Core::getBaseDir();
        } else {
            $baseDir = dirname(__FILE__, 6);
        }
        $allowedDir = realpath($baseDir . '/files/journals/');
        $realPath = realpath($path);
        if ($realPath === false || $allowedDir === false || strpos($realPath, $allowedDir) !== 0) {
            return null;
        }
        return $realPath;
    }

    /**
     * Render optional signature and journal seal image overlays using layout coordinates.
     *
     * @param \TCPDF $pdf
     */
    private function renderOverlayImages($pdf): void {
        $layout = $this->getLayoutForCurrentType();
        $pageW = $pdf->getPageWidth();
        $pageH = $pdf->getPageHeight();

        $overlays = array(
            'signature' => $this->getTemplateSetting('signatureImage'),
            'seal' => $this->getTemplateSetting('sealImage'),
        );

        foreach ($overlays as $block => $rawPath) {
            $realPath = $this->resolveSafeJournalAssetPath($rawPath ? (string) $rawPath : null);
            if (!$realPath || !file_exists($realPath)) {
                continue;
            }
            $cfg = $layout[$block] ?? array();
            if (isset($cfg['visible']) && !$cfg['visible']) {
                continue;
            }
            $x = CertificateLayout::percentToUnits($pageW, $cfg['x'] ?? ($block === 'seal' ? 12 : 66));
            $y = CertificateLayout::percentToUnits($pageH, $cfg['y'] ?? 72);
            $w = CertificateLayout::percentToUnits($pageW, $cfg['w'] ?? ($block === 'seal' ? 12 : 18));
            $h = CertificateLayout::percentToUnits($pageH, $cfg['h'] ?? ($block === 'seal' ? 12 : 10));

            try {
                $pdf->Image($realPath, $x, $y, $w, $h, '', '', '', true, 150, '', false, false, 0, 'CM', false, false);
            } catch (\Throwable $e) {
                error_log('AcademicCertificate: Failed rendering ' . $block . ' image: ' . $e->getMessage());
            }
        }
    }

    /**
     * Retrieve a user's affiliation (localized or DB fallback).
     */
    private function getUserAffiliation($user): string {
        if (!$user) {
            return '';
        }
        $locale = $this->getEffectiveLocale();
        if (method_exists($user, 'getAffiliation')) {
            $aff = trim((string) $user->getAffiliation($locale));
            if ($aff !== '') {
                return $aff;
            }
        }
        if (method_exists($user, 'getLocalizedAffiliation')) {
            $aff = trim((string) $user->getLocalizedAffiliation());
            if ($aff !== '') {
                return $aff;
            }
        }
        try {
            $dao = CertificateDAO::getRegistered();
            if ($dao && method_exists($user, 'getId')) {
                $rows = $dao->retrieve(
                    'SELECT setting_value FROM user_settings ' .
                    'WHERE user_id = ? AND setting_name = ? AND setting_value IS NOT NULL AND setting_value != ? ' .
                    'ORDER BY CASE WHEN locale = ? THEN 0 ELSE 1 END, locale LIMIT 1',
                    array((int) $user->getId(), 'affiliation', '', $locale)
                );
                $row = $rows ? $rows->current() : null;
                if ($row) {
                    $row = (array) $row;
                    return trim(strip_tags((string) ($row['setting_value'] ?? '')));
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return '';
    }

    /**
     * Retrieve journal ISSN (onlineIssn preferred, printIssn fallback).
     */
    private function getContextIssn($context): string {
        if (!$context || !method_exists($context, 'getData')) {
            return '';
        }
        $online = trim((string) $context->getData('onlineIssn'));
        $print = trim((string) $context->getData('printIssn'));
        if ($online !== '' && $print !== '' && $online !== $print) {
            return $online . ' (Online) / ' . $print . ' (Print)';
        }
        return $online !== '' ? $online : $print;
    }

    /**
     * Retrieve publisher institution from context settings.
     */
    private function getContextPublisher($context): string {
        if (!$context || !method_exists($context, 'getData')) {
            return '';
        }
        return trim(strip_tags((string) $context->getData('publisherInstitution')));
    }

    /**
     * Build public journal URL.
     */
    private function getContextUrl($context): string {
        try {
            $request = Application::get()->getRequest();
            $baseUrl = rtrim((string) $request->getBaseUrl(), '/');
            $path = $context && method_exists($context, 'getPath') ? ltrim((string) $context->getPath(), '/') : '';
            if ($baseUrl !== '' && $path !== '') {
                return $baseUrl . '/index.php/' . $path;
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return '';
    }

    /**
     * Retrieve section name, DOI, issue citation, and page range for a submission's current publication.
     *
     * @return array{sectionName:string,doi:string,issueDetails:string,pages:string}
     */
    private function getPublicationMetadata(int $submissionId): array {
        $meta = array(
            'sectionName' => '',
            'doi' => '',
            'issueDetails' => '',
            'pages' => '',
            'urlPath' => '',
        );
        if ($submissionId < 1) {
            return $meta;
        }
        try {
            $dao = CertificateDAO::getRegistered();
            if (!$dao) {
                return $meta;
            }
            $locale = $this->getEffectiveLocale();
            $pubRows = $dao->retrieve(
                'SELECT p.publication_id, p.section_id, p.doi_id, p.url_path, d.doi
                 FROM submissions s
                 INNER JOIN publications p ON p.publication_id = s.current_publication_id
                 LEFT JOIN dois d ON p.doi_id = d.doi_id
                 WHERE s.submission_id = ? LIMIT 1',
                array($submissionId)
            );
            $pub = $pubRows ? $pubRows->current() : null;
            if (!$pub) {
                return $meta;
            }
            $pub = (array) $pub;
            $pubId = (int) ($pub['publication_id'] ?? 0);
            $sectionId = (int) ($pub['section_id'] ?? 0);
            if (!empty($pub['doi'])) {
                $meta['doi'] = trim((string) $pub['doi']);
            }
            if (!empty($pub['url_path'])) {
                $meta['urlPath'] = trim((string) $pub['url_path']);
            }

            if ($sectionId > 0) {
                $secRows = $dao->retrieve(
                    'SELECT setting_value FROM section_settings
                     WHERE section_id = ? AND setting_name = ? AND setting_value IS NOT NULL AND setting_value != ?
                     ORDER BY CASE WHEN locale = ? THEN 0 ELSE 1 END, locale LIMIT 1',
                    array($sectionId, 'title', '', $locale)
                );
                $sec = $secRows ? $secRows->current() : null;
                if ($sec) {
                    $sec = (array) $sec;
                    $meta['sectionName'] = trim(strip_tags((string) ($sec['setting_value'] ?? '')));
                }
            }

            if ($pubId > 0) {
                $psRows = $dao->retrieve(
                    'SELECT setting_name, setting_value FROM publication_settings
                     WHERE publication_id = ? AND setting_name IN (?, ?)',
                    array($pubId, 'pages', 'issueId')
                );
                $issueId = 0;
                foreach ($psRows as $r) {
                    $r = (array) $r;
                    if ($r['setting_name'] === 'pages') {
                        $meta['pages'] = trim((string) $r['setting_value']);
                    } elseif ($r['setting_name'] === 'issueId') {
                        $issueId = (int) $r['setting_value'];
                    }
                }
                if ($issueId > 0) {
                    $issRows = $dao->retrieve(
                        'SELECT volume, number, year FROM issues WHERE issue_id = ? LIMIT 1',
                        array($issueId)
                    );
                    $iss = $issRows ? $issRows->current() : null;
                    if ($iss) {
                        $iss = (array) $iss;
                        $parts = array();
                        if (!empty($iss['volume'])) {
                            $parts[] = 'Vol. ' . $iss['volume'];
                        }
                        if (!empty($iss['number'])) {
                            $parts[] = 'No. ' . $iss['number'];
                        }
                        $label = implode(', ', $parts);
                        if (!empty($iss['year'])) {
                            $label .= ($label !== '' ? ' ' : '') . '(' . $iss['year'] . ')';
                        }
                        $meta['issueDetails'] = trim($label);
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: getPublicationMetadata failed: ' . $e->getMessage());
        }
        return $meta;
    }

    /**
     * Count completed reviews for a reviewer in the given journal context.
     */
    private function getCompletedReviewCount(int $reviewerId, int $contextId): int {
        if ($reviewerId < 1 || $contextId < 1) {
            return 0;
        }
        try {
            $dao = CertificateDAO::getRegistered();
            if (!$dao) {
                return 0;
            }
            $rows = $dao->retrieve(
                'SELECT COUNT(*) AS cnt FROM review_assignments ra
                 INNER JOIN submissions s ON ra.submission_id = s.submission_id
                 WHERE ra.reviewer_id = ? AND s.context_id = ? AND ra.date_completed IS NOT NULL',
                array($reviewerId, $contextId)
            );
            $row = $rows ? $rows->current() : null;
            if ($row) {
                $row = (array) $row;
                return (int) ($row['cnt'] ?? 0);
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return 0;
    }

    /**
     * Retrieve a user's ORCID iD (stripped to clean URI/ID if set).
     */
    private function getUserOrcid($user): string {
        if (!$user) {
            return '';
        }
        if (method_exists($user, 'getOrcid')) {
            $orcid = trim((string) $user->getOrcid());
            if ($orcid !== '') {
                return $orcid;
            }
        }
        if (method_exists($user, 'getData')) {
            $orcid = trim((string) $user->getData('orcid'));
            if ($orcid !== '') {
                return $orcid;
            }
        }
        try {
            $dao = CertificateDAO::getRegistered();
            if ($dao && method_exists($user, 'getId')) {
                $rows = $dao->retrieve(
                    'SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_name = ? LIMIT 1',
                    array((int) $user->getId(), 'orcid')
                );
                $row = $rows ? $rows->current() : null;
                if ($row) {
                    $row = (array) $row;
                    return trim((string) ($row['setting_value'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return '';
    }

    /**
     * Normalize an ORCID iD or URL into a full https://orcid.org/... URL.
     */
    private function formatOrcidUrl(string $orcid): string {
        $orcid = trim($orcid);
        if ($orcid === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $orcid)) {
            return $orcid;
        }
        return 'https://orcid.org/' . ltrim($orcid, '/');
    }

    /**
     * Normalize a DOI string or URL into a full https://doi.org/... URL.
     */
    private function formatDoiUrl(string $doi): string {
        $doi = trim($doi);
        if ($doi === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $doi)) {
            return $doi;
        }
        return 'https://doi.org/' . ltrim($doi, '/');
    }

    /**
     * Generate a consolidated Annual Peer Review Summary PDF for all completed reviews in a year.
     *
     * @param object $reviewer
     * @param object $context
     * @param int $year
     * @param array<int,array<string,string>> $reviews Each item: ['date' => ..., 'title' => ..., 'code' => ...]
     * @param bool $hideTitles
     * @return string PDF binary
     */
    public function generateAnnualSummaryPDF($reviewer, $context, int $year, array $reviews, bool $hideTitles = true): string {
        self::ensureTCPDF();

        $this->reviewer = $reviewer;
        $this->context = $context;

        $orientation = $this->getTemplateSetting('pageOrientation', 'L');
        if (!in_array($orientation, array('P', 'L'), true)) {
            $orientation = 'L';
        }
        $pdf = new \TCPDF($orientation, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('Academic Certificate Manager for OJS');
        $pdf->SetAuthor($this->getContextName($context));
        $pdf->SetTitle('Annual Peer Review Certificate - ' . $year);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(18, 18, 18);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        $this->applyPresetDesign($pdf);
        $this->applyBackground($pdf);
        $this->applyTemplateSettings($pdf);

        $reviewerName = $reviewer ? trim((string) $reviewer->getFullName()) : '';
        if ($reviewerName === '' && $reviewer && method_exists($reviewer, 'getId')) {
            $reviewerName = $this->getReviewerNameFromDB((int) $reviewer->getId());
        }
        $journalName = $this->getContextName($context);
        $count = count($reviews);

        $needsUnicode = $this->containsNonLatin($reviewerName) || $this->containsNonLatin($journalName);
        if (!$needsUnicode && !$hideTitles) {
            foreach ($reviews as $rev) {
                if ($this->containsNonLatin((string) ($rev['title'] ?? ''))) {
                    $needsUnicode = true;
                    break;
                }
            }
        }
        $font = $needsUnicode ? 'dejavusans' : $this->getTemplateSetting('fontFamily', 'dejavusans');
        if (!in_array($font, array('helvetica', 'times', 'courier', 'dejavusans'), true)) {
            $font = 'dejavusans';
        }
        $this->effectiveFont = $font;

        $pageW = $pdf->getPageWidth();
        $baseSize = max(10, min(16, (int) $this->getTemplateSetting('fontSize', 12)));
        $preset = $this->getActivePreset();
        if ($preset && isset($preset['accentColor'])) {
            $pdf->SetTextColor($preset['accentColor'][0], $preset['accentColor'][1], $preset['accentColor'][2]);
        }

        $pdf->SetFont($font, 'B', round($baseSize * 1.85));
        $pdf->SetXY(15, 22);
        $pdf->Cell($pageW - 30, 10, 'ANNUAL CERTIFICATE OF PEER REVIEW', 0, 1, 'C');

        $r = max(0, min(255, (int) $this->getTemplateSetting('textColorR', 0)));
        $g = max(0, min(255, (int) $this->getTemplateSetting('textColorG', 0)));
        $b = max(0, min(255, (int) $this->getTemplateSetting('textColorB', 0)));
        $pdf->SetTextColor($r, $g, $b);

        $pdf->SetFont($font, '', round($baseSize * 1.08));
        $pdf->SetXY(20, 42);
        $intro = sprintf(
            "This certifies that %s completed %d peer review(s) for %s during %d.",
            $reviewerName,
            $count,
            $journalName,
            $year
        );
        $pdf->MultiCell($pageW - 40, 7, $intro, 0, 'C');

        $y = 64;
        $pdf->SetFont($font, '', round($baseSize * 0.85));
        $maxRows = min(10, $count);
        for ($i = 0; $i < $maxRows; $i++) {
            $item = $reviews[$i];
            $line = ($i + 1) . '. ' . ($item['date'] ?? '');
            if (!$hideTitles && !empty($item['title'])) {
                $title = strip_tags((string) $item['title']);
                if (strlen($title) > 75) {
                    $title = substr($title, 0, 72) . '...';
                }
                $line .= ' — ' . $title;
            }
            if (!empty($item['code'])) {
                $line .= ' [' . $item['code'] . ']';
            }
            $pdf->SetXY(24, $y);
            $pdf->Cell($pageW - 48, 6, $line, 0, 1, 'L');
            $y += 7.5;
        }
        if ($count > $maxRows) {
            $pdf->SetXY(24, $y);
            $pdf->Cell($pageW - 48, 6, sprintf('... and %d additional completed review(s) in %d.', $count - $maxRows, $year), 0, 1, 'L');
        }

        $this->renderOverlayImages($pdf);

        $pdf->SetFont($font, 'I', round($baseSize * 0.8));
        $pdf->SetXY(20, $pdf->getPageHeight() - 24);
        $pdf->Cell($pageW - 40, 6, $journalName . ' · Issued ' . date('F j, Y'), 0, 0, 'C');

        return $pdf->Output('annual_review_certificate_' . $year . '.pdf', 'S');
    }
}
