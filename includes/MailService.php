<?php
/**
 * MailService - Reusable email notification
 * Uses mail() by default; structure allows SMTP later
 */

class MailService
{
    private string $fromEmail;
    private string $fromName;

    public function __construct(string $fromEmail = 'noreply@vms.local', string $fromName = 'VMS')
    {
        $this->fromEmail = $fromEmail;
        $this->fromName = $fromName;
    }

    /**
     * Send email (PHP mail() - simulation allowed in dev)
     * Can be extended to use PHPMailer/SMTP
     */
    public function sendMail(string $to, string $subject, string $message): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
            'Reply-To: ' . $this->fromEmail,
            'X-Mailer: PHP/' . phpversion(),
        ];
        $body = $this->wrapHtml($subject, $message);
        return @mail($to, $subject, $body, implode("\r\n", $headers));
    }

    /**
     * Wrap message in simple HTML template
     */
    private function wrapHtml(string $subject, string $body): string
    {
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($subject) . '</title></head><body style="font-family:sans-serif;max-width:600px;">' . $body . '</body></html>';
    }

    /**
     * Send confirmation after visitor registers
     */
    public function sendRegistrationConfirmation(string $to, string $visitorName, string $visitDate, string $hostName): bool
    {
        $subject = 'Visit Registration Received';
        $message = '<h2>Registration Received</h2><p>Dear ' . htmlspecialchars($visitorName) . ',</p><p>Your visit request for <strong>' . htmlspecialchars($visitDate) . '</strong> (Host: ' . htmlspecialchars($hostName) . ') has been received. You will receive another email once approved.</p><p>Best regards,<br>VMS</p>';
        return $this->sendMail($to, $subject, $message);
    }

    /**
     * Send approval email with QR link
     */
    public function sendApprovalEmail(string $to, string $visitorName, string $visitDate, string $hostName, string $qrCodeLink = ''): bool
    {
        $subject = 'Visit Approved';
        $qrBlock = $qrCodeLink ? '<p><strong>QR Code:</strong> <a href="' . htmlspecialchars($qrCodeLink) . '">' . htmlspecialchars($qrCodeLink) . '</a></p>' : '<p>(QR code will be provided at check-in)</p>';
        $message = '<h2>Visit Approved</h2><p>Dear ' . htmlspecialchars($visitorName) . ',</p><p>Your visit on <strong>' . htmlspecialchars($visitDate) . '</strong> has been approved.</p><p><strong>Host:</strong> ' . htmlspecialchars($hostName) . '</p>' . $qrBlock . '<p>Best regards,<br>VMS</p>';
        return $this->sendMail($to, $subject, $message);
    }

    /**
     * Send rejection email
     */
    public function sendRejectionEmail(string $to, string $visitorName, string $visitDate, string $hostName, string $rejectionReason = ''): bool
    {
        $subject = 'Visit Request Rejected';
        $reasonBlock = $rejectionReason ? '<p><strong>Reason:</strong> ' . htmlspecialchars($rejectionReason) . '</p>' : '';
        $message = '<h2>Visit Request Rejected</h2><p>Dear ' . htmlspecialchars($visitorName) . ',</p><p>Your visit request for <strong>' . htmlspecialchars($visitDate) . '</strong> (Host: ' . htmlspecialchars($hostName) . ') has been rejected.</p>' . $reasonBlock . '<p>Best regards,<br>VMS</p>';
        return $this->sendMail($to, $subject, $message);
    }
}
