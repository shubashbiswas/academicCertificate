<?php
/**
 * @file plugins/generic/academicCertificate/classes/CertificateTemplatePresets.php
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * @class CertificateTemplatePresets
 * @ingroup plugins_generic_academicCertificate
 *
 * @brief Built-in premade certificate template presets (Classic, Modern, Academic, Minimal, Corporate)
 */

namespace APP\plugins\generic\academicCertificate\classes;

class CertificateTemplatePresets {

    const PRESET_CUSTOM = 'custom';
    const PRESET_CLASSIC = 'classic';
    const PRESET_MODERN = 'modern';
    const PRESET_ACADEMIC = 'academic';
    const PRESET_MINIMAL = 'minimal';
    const PRESET_CORPORATE = 'corporate';

    /**
     * Valid preset keys.
     *
     * @return array<int,string>
     */
    public static function getValidKeys(): array {
        return array(
            self::PRESET_CUSTOM,
            self::PRESET_CLASSIC,
            self::PRESET_MODERN,
            self::PRESET_ACADEMIC,
            self::PRESET_MINIMAL,
            self::PRESET_CORPORATE,
        );
    }

    /**
     * Normalize preset key against allowed values.
     */
    public static function normalizeKey(?string $key): string {
        $key = strtolower(trim((string) $key));
        return in_array($key, self::getValidKeys(), true) ? $key : self::PRESET_CUSTOM;
    }

    /**
     * Return all premade presets (excluding 'custom') with visual metadata,
     * typography, colors, orientation, layout block positions, and recommended text.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function getPresets(): array {
        return array(
            self::PRESET_CLASSIC => array(
                'id' => self::PRESET_CLASSIC,
                'nameKey' => 'plugins.generic.academicCertificate.preset.classic.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.classic.description',
                'pageOrientation' => 'L',
                'fontFamily' => 'times',
                'fontSize' => 12,
                'textColor' => array(31, 41, 55),
                'accentColor' => array(24, 46, 82),       // Deep Oxford Navy
                'secondaryColor' => array(184, 142, 56),  // Antique Gold
                'canvasColor' => array(253, 251, 245),    // Warm Archival Ivory
                'badge' => 'A4 Landscape · Ivory & Gold Crest',
                'layouts' => self::getClassicLandscapeLayout(),
                'texts' => self::getRecommendedTexts(),
            ),
            self::PRESET_MODERN => array(
                'id' => self::PRESET_MODERN,
                'nameKey' => 'plugins.generic.academicCertificate.preset.modern.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.modern.description',
                'pageOrientation' => 'L',
                'fontFamily' => 'helvetica',
                'fontSize' => 12,
                'textColor' => array(30, 41, 59),
                'accentColor' => array(15, 118, 110),     // Deep Emerald Teal
                'secondaryColor' => array(20, 184, 166),  // Bright Teal Accent
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Landscape · Geometric Teal',
                'layouts' => array(
                    'header' => array('x' => 13, 'y' => 11, 'w' => 76, 'align' => 'L', 'fontScale' => 2.0),
                    'body'   => array('x' => 13, 'y' => 30, 'w' => 76, 'h' => 41, 'align' => 'L', 'fontScale' => 1.15),
                    'footer' => array('x' => 13, 'y' => 77, 'w' => 64, 'align' => 'L', 'fontScale' => 0.833),
                    'code'   => array('x' => 13, 'y' => 89, 'w' => 54, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
                    'qr'     => array('x' => 84, 'y' => 76, 'w' => 11, 'h' => 15, 'visible' => true),
                ),
                'texts' => self::getRecommendedTexts(),
            ),
            self::PRESET_ACADEMIC => array(
                'id' => self::PRESET_ACADEMIC,
                'nameKey' => 'plugins.generic.academicCertificate.preset.academic.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.academic.description',
                'pageOrientation' => 'P',
                'fontFamily' => 'times',
                'fontSize' => 12,
                'textColor' => array(31, 41, 55),
                'accentColor' => array(127, 29, 29),      // University Crimson
                'secondaryColor' => array(180, 138, 48),  // Burnished Gold
                'canvasColor' => array(252, 249, 242),    // Cream Vellum
                'badge' => 'A4 Portrait · Heraldic Diploma',
                'layouts' => self::getCenteredPortraitLayout(),
                'texts' => self::getRecommendedTexts(),
            ),
            self::PRESET_MINIMAL => array(
                'id' => self::PRESET_MINIMAL,
                'nameKey' => 'plugins.generic.academicCertificate.preset.minimal.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.minimal.description',
                'pageOrientation' => 'L',
                'fontFamily' => 'helvetica',
                'fontSize' => 12,
                'textColor' => array(24, 24, 27),
                'accentColor' => array(24, 24, 27),       // Rich Charcoal
                'secondaryColor' => array(161, 161, 170), // Architectural Slate
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Landscape · Swiss Editorial',
                'layouts' => self::getMinimalLandscapeLayout(),
                'texts' => self::getRecommendedTexts(),
            ),
            self::PRESET_CORPORATE => array(
                'id' => self::PRESET_CORPORATE,
                'nameKey' => 'plugins.generic.academicCertificate.preset.corporate.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.corporate.description',
                'pageOrientation' => 'L',
                'fontFamily' => 'helvetica',
                'fontSize' => 12,
                'textColor' => array(30, 41, 59),
                'accentColor' => array(30, 58, 138),      // Royal Cobalt
                'secondaryColor' => array(241, 245, 249), // Cool Slate Band
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Landscape · Executive Ribbon',
                'layouts' => array(
                    'header' => array('x' => 12, 'y' => 9,  'w' => 70, 'align' => 'L', 'fontScale' => 1.95),
                    'body'   => array('x' => 12, 'y' => 30, 'w' => 76, 'h' => 42, 'align' => 'C', 'fontScale' => 1.15),
                    'footer' => array('x' => 12, 'y' => 77, 'w' => 66, 'align' => 'C', 'fontScale' => 0.85),
                    'code'   => array('x' => 12, 'y' => 89, 'w' => 54, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
                    'qr'     => array('x' => 84, 'y' => 76, 'w' => 11, 'h' => 15, 'visible' => true),
                ),
                'texts' => self::getRecommendedTexts(),
            ),
        );
    }

    /**
     * Get a single preset definition by key, or null for 'custom' / unknown.
     *
     * @return array<string,mixed>|null
     */
    public static function getPreset(?string $key): ?array {
        $presets = self::getPresets();
        $normalized = self::normalizeKey($key);
        return $presets[$normalized] ?? null;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function getClassicLandscapeLayout(): array {
        return array(
            'header' => array('x' => 11, 'y' => 14, 'w' => 78, 'align' => 'C', 'fontScale' => 2.0),
            'body'   => array('x' => 12, 'y' => 31, 'w' => 76, 'h' => 40, 'align' => 'C', 'fontScale' => 1.167),
            'footer' => array('x' => 11, 'y' => 81, 'w' => 70, 'align' => 'C', 'fontScale' => 0.833),
            'code'   => array('x' => 11, 'y' => 89, 'w' => 52, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
            'qr'     => array('x' => 84, 'y' => 76, 'w' => 11, 'h' => 15, 'visible' => true),
        );
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function getMinimalLandscapeLayout(): array {
        return array(
            'header' => array('x' => 11, 'y' => 12, 'w' => 78, 'align' => 'C', 'fontScale' => 1.85),
            'body'   => array('x' => 12, 'y' => 31, 'w' => 76, 'h' => 41, 'align' => 'C', 'fontScale' => 1.15),
            'footer' => array('x' => 12, 'y' => 77, 'w' => 68, 'align' => 'C', 'fontScale' => 0.833),
            'code'   => array('x' => 11, 'y' => 89, 'w' => 52, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
            'qr'     => array('x' => 84, 'y' => 76, 'w' => 11, 'h' => 15, 'visible' => true),
        );
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function getCenteredPortraitLayout(): array {
        return array(
            'header' => array('x' => 10, 'y' => 16, 'w' => 80, 'align' => 'C', 'fontScale' => 1.85),
            'body'   => array('x' => 11, 'y' => 27, 'w' => 78, 'h' => 43, 'align' => 'C', 'fontScale' => 1.12),
            'footer' => array('x' => 10, 'y' => 80, 'w' => 66, 'align' => 'C', 'fontScale' => 0.82),
            'code'   => array('x' => 10, 'y' => 90, 'w' => 54, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
            'qr'     => array('x' => 78, 'y' => 82, 'w' => 14, 'h' => 11, 'visible' => true),
        );
    }

    /**
     * Ready-to-use default text templates for all 4 certificate types.
     *
     * @return array<string,array<string,string>>
     */
    private static function getRecommendedTexts(): array {
        return array(
            'reviewer' => array(
                'header' => 'CERTIFICATE OF PEER REVIEW',
                'body' => "This certificate is proudly presented to\n\n{{\$reviewerName}}\n{{?affiliation}}{{\$affiliation}}\n{{/affiliation}}{{?orcidUrl}}ORCID: {{\$orcidUrl}}\n{{/orcidUrl}}\nin recognition of valuable peer review service{{?reviewRound}} ({{\$reviewRound}}){{/reviewRound}} for\n\n{{\$journalName}}{{?journalIssn}} (ISSN: {{\$journalIssn}}){{/journalIssn}}\n\nManuscript: \"{{\$submissionTitle}}\" (ID #{{\$submissionId}})\n{{?sectionName}}Section: {{\$sectionName}}  |  {{/sectionName}}Completed on {{\$reviewDate}}",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}{{?publisher}} · {{\$publisher}}{{/publisher}}{{?journalUrl}}\n{{\$journalUrl}}{{/journalUrl}}",
            ),
            'acceptance' => array(
                'header' => 'CERTIFICATE OF ARTICLE ACCEPTANCE',
                'body' => "This is to certify that the manuscript\n\n\"{{\$articleTitle}}\"\n(Submission ID #{{\$submissionId}}{{?sectionName}} · {{\$sectionName}}{{/sectionName}})\n\nauthored by {{\$authors}}\n\nhas been formally accepted for publication in {{\$journalName}}{{?journalIssn}} (ISSN: {{\$journalIssn}}){{/journalIssn}} on {{\$acceptanceDate}}.",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}{{?publisher}} · {{\$publisher}}{{/publisher}}{{?journalUrl}}\n{{\$journalUrl}}{{/journalUrl}}",
            ),
            'author' => array(
                'header' => 'AUTHOR PUBLICATION CERTIFICATE',
                'body' => "This certifies that\n\n{{\$authorName}}{{?affiliation}} ({{\$affiliation}}){{/affiliation}}\n{{?orcidUrl}}ORCID: {{\$orcidUrl}}\n{{/orcidUrl}}\nhas published the peer-reviewed article\n\n\"{{\$articleTitle}}\"\n\nin {{\$journalName}}{{?journalIssn}} (ISSN: {{\$journalIssn}}){{/journalIssn}} on {{\$publicationDate}}.\n{{?issueDetails}}{{\$issueDetails}}{{?pages}}, pp. {{\$pages}}{{/pages}}\n{{/issueDetails}}{{?doiUrl}}DOI: {{\$doiUrl}}\n{{/doiUrl}}{{?articleUrl}}Article URL: {{\$articleUrl}}{{/articleUrl}}",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}{{?publisher}} · {{\$publisher}}{{/publisher}}{{?journalUrl}}\n{{\$journalUrl}}{{/journalUrl}}",
            ),
            'editor' => array(
                'header' => 'CERTIFICATE OF EDITORIAL SERVICE',
                'body' => "This certificate is awarded to\n\n{{\$recipientName}}\n{{?roleType}}Role: {{\$roleType}}\n{{/roleType}}{{?affiliation}}{{\$affiliation}}\n{{/affiliation}}{{?orcidUrl}}ORCID: {{\$orcidUrl}}\n{{/orcidUrl}}\nin appreciation of dedicated editorial leadership and scholarly service to\n\n{{\$journalName}}{{?journalIssn}} (ISSN: {{\$journalIssn}}){{/journalIssn}}\n\nIssued on {{\$dateIssued}}",
                'footer' => "Editor-in-Chief                                        Editorial Board\n{{\$journalName}}{{?publisher}} · {{\$publisher}}{{/publisher}}{{?journalUrl}}\n{{\$journalUrl}}{{/journalUrl}}",
            ),
        );
    }
}
