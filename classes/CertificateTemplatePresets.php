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
                'accentColor' => array(27, 54, 93),      // Deep Navy
                'secondaryColor' => array(197, 155, 39), // Warm Gold
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Landscape · Navy & Gold',
                'layouts' => self::getCenteredLandscapeLayout(15, 34, 77, 88),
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
                'accentColor' => array(13, 148, 136),    // Teal
                'secondaryColor' => array(15, 118, 110),
                'canvasColor' => array(240, 253, 250),   // Pale Ice-Teal
                'badge' => 'A4 Landscape · Teal Accent',
                'layouts' => array(
                    'header' => array('x' => 14, 'y' => 12, 'w' => 78, 'align' => 'C', 'fontScale' => 2.0),
                    'body'   => array('x' => 14, 'y' => 33, 'w' => 78, 'h' => 40, 'align' => 'C', 'fontScale' => 1.167),
                    'footer' => array('x' => 14, 'y' => 76, 'w' => 78, 'align' => 'C', 'fontScale' => 0.833),
                    'code'   => array('x' => 14, 'y' => 88, 'w' => 50, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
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
                'accentColor' => array(127, 29, 29),     // Deep Crimson
                'secondaryColor' => array(197, 155, 39), // Warm Gold
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Portrait · Crimson Diploma',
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
                'textColor' => array(31, 41, 55),
                'accentColor' => array(31, 41, 55),      // Charcoal
                'secondaryColor' => array(156, 163, 175),// Subtle Hairline Gray
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Landscape · Monochrome',
                'layouts' => self::getCenteredLandscapeLayout(13, 33, 76, 88),
                'texts' => self::getRecommendedTexts(),
            ),
            self::PRESET_CORPORATE => array(
                'id' => self::PRESET_CORPORATE,
                'nameKey' => 'plugins.generic.academicCertificate.preset.corporate.name',
                'descriptionKey' => 'plugins.generic.academicCertificate.preset.corporate.description',
                'pageOrientation' => 'P',
                'fontFamily' => 'helvetica',
                'fontSize' => 12,
                'textColor' => array(31, 41, 55),
                'accentColor' => array(30, 64, 175),     // Deep Corporate Blue
                'secondaryColor' => array(239, 246, 255),// Pale Blue Band
                'canvasColor' => array(255, 255, 255),
                'badge' => 'A4 Portrait · Blue Band',
                'layouts' => array(
                    'header' => array('x' => 14, 'y' => 8,  'w' => 76, 'align' => 'L', 'fontScale' => 1.9),
                    'body'   => array('x' => 14, 'y' => 28, 'w' => 76, 'h' => 44, 'align' => 'C', 'fontScale' => 1.15),
                    'footer' => array('x' => 14, 'y' => 76, 'w' => 76, 'align' => 'C', 'fontScale' => 0.85),
                    'code'   => array('x' => 14, 'y' => 89, 'w' => 52, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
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
    private static function getCenteredLandscapeLayout(int $headerY, int $bodyY, int $footerY, int $codeY): array {
        return array(
            'header' => array('x' => 10, 'y' => $headerY, 'w' => 80, 'align' => 'C', 'fontScale' => 2.0),
            'body'   => array('x' => 10, 'y' => $bodyY,   'w' => 80, 'h' => 40, 'align' => 'C', 'fontScale' => 1.167),
            'footer' => array('x' => 10, 'y' => $footerY, 'w' => 80, 'align' => 'C', 'fontScale' => 0.833),
            'code'   => array('x' => 12, 'y' => $codeY,   'w' => 52, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
        );
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function getCenteredPortraitLayout(): array {
        return array(
            'header' => array('x' => 10, 'y' => 13, 'w' => 80, 'align' => 'C', 'fontScale' => 1.9),
            'body'   => array('x' => 10, 'y' => 30, 'w' => 80, 'h' => 42, 'align' => 'C', 'fontScale' => 1.15),
            'footer' => array('x' => 10, 'y' => 75, 'w' => 80, 'align' => 'C', 'fontScale' => 0.85),
            'code'   => array('x' => 12, 'y' => 89, 'w' => 52, 'align' => 'L', 'fontScale' => 0.667, 'visible' => true),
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
                'body' => "This certificate is proudly presented to\n\n{{\$reviewerName}}\n\nin recognition of valuable peer review service for\n\n{{\$journalName}}\n\nManuscript: \"{{\$submissionTitle}}\"\nCompleted on {{\$reviewDate}}",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}",
            ),
            'acceptance' => array(
                'header' => 'CERTIFICATE OF ARTICLE ACCEPTANCE',
                'body' => "This is to certify that the manuscript\n\n\"{{\$articleTitle}}\"\n\nby {{\$authors}}\n\nhas been accepted for publication in {{\$journalName}} on {{\$acceptanceDate}}.",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}",
            ),
            'author' => array(
                'header' => 'AUTHOR PUBLICATION CERTIFICATE',
                'body' => "This certifies that\n\n{{\$authorName}}\n\nhas published the peer-reviewed article\n\n\"{{\$articleTitle}}\"\n\nin {{\$journalName}} on {{\$publicationDate}}.",
                'footer' => "Editor-in-Chief                                        Managing Editor\n{{\$journalName}}",
            ),
            'editor' => array(
                'header' => 'CERTIFICATE OF EDITORIAL SERVICE',
                'body' => "This certificate is awarded to\n\n{{\$reviewerName}}\n\nin appreciation of dedicated editorial service to\n\n{{\$journalName}}\n\nIssued on {{\$currentDate}}",
                'footer' => "Editor-in-Chief                                        Editorial Board\n{{\$journalName}}",
            ),
        );
    }
}
