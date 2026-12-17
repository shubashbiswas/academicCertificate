<?php
/**
 * @file plugins/generic/academicCertificate/classes/services/CertificateNotificationService.php
 *
 * Sends OJS 3.5 Mailable notifications for issued certificates and updates notification_sent_at.
 */

namespace APP\plugins\generic\academicCertificate\classes\services;

use APP\facades\Repo;
use APP\plugins\generic\academicCertificate\AcademicCertificatePlugin;
use APP\plugins\generic\academicCertificate\classes\AcademicCertificateMailable;
use APP\plugins\generic\academicCertificate\classes\Certificate;
use Illuminate\Support\Facades\Mail;

require_once(dirname(dirname(__DIR__)) . '/AcademicCertificatePlugin.php');

class CertificateNotificationService {

    /**
     * Send notification email for an issued certificate and stamp notification_sent_at.
     *
     * @param object $plugin AcademicCertificatePlugin
     * @param Certificate $certificate
     * @param object $context
     * @param object $request
     * @param string|null $pdfContent Optional PDF binary to attach
     * @return bool
     */
    public static function sendForCertificate($plugin, Certificate $certificate, $context, $request, ?string $pdfContent = null): bool {
        if (!$plugin || !$context || !$request || $certificate->isRevoked()) {
            return false;
        }

        $recipientId = (int) ($certificate->getUserId() ?: $certificate->getReviewerId());
        if ($recipientId < 1 || !class_exists('APP\facades\Repo') || !class_exists('PKP\mail\Mailable')) {
            return false;
        }

        $recipient = Repo::user()->get($recipientId);
        if (!$recipient || !$recipient->getEmail()) {
            return false;
        }

        require_once($plugin->getPluginPath() . '/classes/AcademicCertificateMailable.php');

        $downloadUrl = self::buildDownloadUrl($certificate, $request);
        $verifyUrl = self::buildVerifyUrl($certificate, $request);
        $journalName = $context->getLocalizedName();
        $journalUrl = rtrim((string) $request->getBaseUrl(), '/') . '/' . ltrim((string) $context->getPath(), '/');

        $mailable = new AcademicCertificateMailable();
        $mailable->setData(array(
            'reviewerName' => $recipient->getFullName(),
            'recipientName' => $recipient->getFullName(),
            'certificateUrl' => $downloadUrl,
            'verifyUrl' => $verifyUrl,
            'certificateNumber' => $certificate->getCertificateNumber() ?: $certificate->getCertificateCode(),
            'journalName' => $journalName,
            'journalUrl' => $journalUrl,
        ));

        $locale = $context->getPrimaryLocale();
        $subject = null;
        $body = null;

        try {
            $template = Repo::emailTemplate()->getByKey(
                (int) $context->getId(),
                $mailable::getEmailTemplateKey()
            );
            if ($template) {
                $subject = $template->getLocalizedData('subject', $locale);
                $body = $template->getLocalizedData('body', $locale);
            }
        } catch (\Throwable $e) {
            error_log('AcademicCertificate: email template lookup failed: ' . $e->getMessage());
        }

        if (!$subject || !$body || $certificate->getCertificateType() !== Certificate::TYPE_REVIEWER) {
            $defaults = self::buildFallbackContent($certificate, $recipient->getFullName(), $downloadUrl, $verifyUrl, $journalName, $journalUrl);
            if (!$subject || $certificate->getCertificateType() !== Certificate::TYPE_REVIEWER) {
                $subject = $defaults['subject'];
            }
            if (!$body || $certificate->getCertificateType() !== Certificate::TYPE_REVIEWER) {
                $body = $defaults['body'];
            }
        }

        $sender = $request->getUser();
        if ($sender) {
            $mailable->sender($sender);
        } elseif ($context->getData('contactEmail')) {
            $mailable->from($context->getData('contactEmail'), (string) $context->getData('contactName'));
        }

        $mailable
            ->to($recipient->getEmail(), $recipient->getFullName())
            ->subject($subject)
            ->body($body);

        if ($pdfContent !== null && $pdfContent !== '' && method_exists($mailable, 'attachData')) {
            $filename = 'certificate_' . ($certificate->getCertificateNumber() ?: $certificate->getCertificateCode()) . '.pdf';
            $mailable->attachData($pdfContent, $filename, array('mime' => 'application/pdf'));
        }

        Mail::send($mailable);

        $dao = $plugin->getCertificateDao();
        if ($dao && $certificate->getCertificateId()) {
            $dao->markNotificationSent((int) $certificate->getCertificateId(), (int) $context->getId());
        }

        return true;
    }

    /**
     * Build the direct download URL for any certificate type.
     */
    private static function buildDownloadUrl(Certificate $certificate, $request): string {
        if ($certificate->getCertificateType() === Certificate::TYPE_REVIEWER && $certificate->getReviewId()) {
            return AcademicCertificatePlugin::buildPageUrl($request, 'certificate', 'download', array((int) $certificate->getReviewId()));
        }
        return AcademicCertificatePlugin::buildPageUrl($request, 'certificate', 'downloadCertificate', array((int) $certificate->getCertificateId()));
    }

    /**
     * Build the public verification URL for any certificate.
     */
    private static function buildVerifyUrl(Certificate $certificate, $request): string {
        $code = (string) $certificate->getCertificateCode();
        if ($code === '') {
            return '';
        }
        return AcademicCertificatePlugin::buildPageUrl($request, 'certificate', 'verify', array($code));
    }

    /**
     * Build localized fallback subject and body when no custom email template is configured.
     *
     * @return array{subject:string,body:string}
     */
    private static function buildFallbackContent(
        Certificate $certificate,
        string $recipientName,
        string $downloadUrl,
        string $verifyUrl,
        string $journalName,
        string $journalUrl
    ): array {
        $typeLabel = match ($certificate->getCertificateType()) {
            Certificate::TYPE_ACCEPTANCE => 'Article Acceptance Certificate',
            Certificate::TYPE_AUTHOR => 'Author Publication Certificate',
            Certificate::TYPE_EDITOR => 'Editorial Service Certificate',
            default => 'Peer Review Certificate',
        };

        $subject = sprintf('%s — %s', $typeLabel, $journalName);
        $verifyLine = $verifyUrl !== '' ? ("\n\nVerify authenticity:\n" . $verifyUrl) : '';
        $body = sprintf(
            "Dear %s,\n\nYour %s from %s is now available.\n\nDownload link:\n%s%s\n\nCertificate Code: %s\n\nBest regards,\n%s\n%s",
            $recipientName,
            $typeLabel,
            $journalName,
            $downloadUrl,
            $verifyLine,
            $certificate->getCertificateNumber() ?: $certificate->getCertificateCode(),
            $journalName,
            $journalUrl
        );

        return array('subject' => $subject, 'body' => $body);
    }
}
