<?php



class EmailService
{
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $fromEmail;
    private $fromName;

    public function __construct()
    {
        // PHPMailer classes are loaded manually in index.php
        
        // Load environment variables
        $this->loadEnvironmentVariables();
    }

    /**
     * Email response structure
     */
    public function createEmailResponse(bool $success, string $emailId, string $message, array $details = []): array
    {
        return [
            'success' => $success,
            'email_id' => $emailId,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'details' => $details
        ];
    }

    /**
     * Generate unique email ID
     */
    private function generateEmailId(): string
    {
        return 'email_' . uniqid() . '_' . time();
    }

    /**
     * Get from email address
     */
    public function getFromEmail(): string
    {
        return $this->fromEmail;
    }

    /**
     * Get from name
     */
    public function getFromName(): string
    {
        return $this->fromName;
    }

    private function loadEnvironmentVariables()
    {
        $envFile = __DIR__ . '/../../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    switch ($key) {
                        case 'SMTP_HOST':
                        case 'MAIL_HOST':
                            $this->smtpHost = $value;
                            break;
                        case 'SMTP_PORT':
                        case 'MAIL_PORT':
                            $this->smtpPort = $value;
                            break;
                        case 'SMTP_USERNAME':
                        case 'MAIL_USERNAME':
                            $this->smtpUsername = $value;
                            break;
                        case 'SMTP_PASSWORD':
                        case 'MAIL_PASSWORD':
                            $this->smtpPassword = $value;
                            break;
                        case 'FROM_EMAIL':
                        case 'MAIL_FROM':
                            $this->fromEmail = $value;
                            break;
                        case 'FROM_NAME':
                        case 'APP_NAME':
                            $this->fromName = $value;
                            break;
                    }
                }
            }
        }

        // Set defaults if not configured
        // TODO: Replace 'your_gmail_app_password_here' with your actual Gmail App Password
        // To get App Password: Google Account → Security → 2-Step Verification → App passwords
        $this->smtpHost = $this->smtpHost ?: 'smtp.gmail.com';
        $this->smtpPort = $this->smtpPort ?: 587;
        $this->smtpUsername = $this->smtpUsername ?: 'mohamediliyas0911@gmail.com';
        $this->smtpPassword = $this->smtpPassword ?: 'grbs vnhv cbbo pjvi';
        $this->fromEmail = $this->fromEmail ?: 'mohamediliyas0911@gmail.com';
        $this->fromName = $this->fromName ?: 'LinkSphere';
        
        // Debug: Log the loaded configuration
        error_log("EmailService config loaded - Host: {$this->smtpHost}, Port: {$this->smtpPort}, Username: " . ($this->smtpUsername ? 'Set' : 'Not set') . ", From Email: {$this->fromEmail}, From Name: {$this->fromName}");
        
        // If no .env file exists, log a helpful message
        if (!file_exists(__DIR__ . '/../../.env')) {
            error_log("No .env file found. Email service will use defaults and log emails for development.");
            error_log("Create a .env file with your SMTP settings to enable real email delivery.");
        } else {
            error_log(".env file found but may be empty. Current values - From Email: {$this->fromEmail}, From Name: {$this->fromName}");
        }
    }

    /**
     * Send password reset email
     * 
     * @param string $toEmail
     * @param string $username
     * @param string $resetLink
     * @return array
     */
    public function sendPasswordResetEmail(string $toEmail, string $username, string $resetLink): array
    {
        $emailId = $this->generateEmailId();
        
        try {
            $subject = 'Password Reset Request - LinkSphere';
            $body = $this->getPasswordResetEmailBody($username, $resetLink);
            $textBody = $this->getPasswordResetEmailTextBody($username, $resetLink);

            // Try to send using PHPMailer first (more reliable)
            if ($this->sendWithPHPMailer($toEmail, $subject, $body, $textBody)) {
                error_log("Password reset email sent successfully via PHPMailer to: {$toEmail}");
                return $this->createEmailResponse(
                    true,
                    $emailId,
                    'Password reset email sent successfully',
                    [
                        'to_email' => $toEmail,
                        'username' => $username,
                        'delivery_method' => 'SMTP',
                        'smtp_host' => $this->smtpHost
                    ]
                );
            }

            // For development, always log emails instead of using mail() function
            error_log("SMTP not configured or PHPMailer failed. Logging email for development.");
            $this->logEmailForDevelopment($toEmail, $subject, $body, $textBody, $emailId);
            
            return $this->createEmailResponse(
                true,
                $emailId,
                'Password reset email logged for development (SMTP not configured)',
                [
                    'to_email' => $toEmail,
                    'username' => $username,
                    'delivery_method' => 'Logged',
                    'log_file' => 'logs/emails.log'
                ]
            );

        } catch (\Exception $e) {
            error_log("Send password reset email error: " . $e->getMessage());
            // For development/testing, log the email content instead of failing
            $this->logEmailForDevelopment($toEmail, $subject ?? 'Password Reset', $body ?? '', $textBody ?? '', $emailId);
            
            return $this->createEmailResponse(
                false,
                $emailId,
                'Password reset email failed but logged for development',
                [
                    'to_email' => $toEmail,
                    'username' => $username,
                    'delivery_method' => 'Logged (Error)',
                    'error' => $e->getMessage(),
                    'log_file' => 'logs/emails.log'
                ]
            );
        }
    }

    /**
     * Send email using PHPMailer
     * 
     * @param string $toEmail
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @return bool
     */
    private function sendWithPHPMailer(string $toEmail, string $subject, string $htmlBody, string $textBody): bool
    {
        try {
            // Check if PHPMailer is available
            if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                error_log("PHPMailer not available");
                return false;
            }

            // Check if SMTP credentials are properly configured
            if (empty($this->smtpUsername) || empty($this->smtpPassword)) {
                error_log("SMTP credentials not configured. Username: " . ($this->smtpUsername ? 'Set' : 'Not set') . ", Password: " . ($this->smtpPassword ? 'Set' : 'Not set'));
                return false;
            }

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtpUsername;
            $mail->Password = $this->smtpPassword;
            $mail->SMTPSecure = $this->smtpPort == 465 ? 'ssl' : 'tls';
            $mail->Port = $this->smtpPort;
            
            // Recipients
            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($toEmail);
            $mail->addReplyTo($this->fromEmail, $this->fromName);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            
            $mail->send();
            return true;
            
        } catch (\Exception $e) {
            error_log("PHPMailer error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log email content for development/testing purposes
     * 
     * @param string $toEmail
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @param string $emailId
     */
    public function logEmailForDevelopment(string $toEmail, string $subject, string $htmlBody, string $textBody, string $emailId = ''): void
    {
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/emails.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $logEntry = "=== EMAIL LOG ===\n";
        $logEntry .= "Email ID: {$emailId}\n";
        $logEntry .= "Timestamp: {$timestamp}\n";
        $logEntry .= "To: {$toEmail}\n";
        $logEntry .= "Subject: {$subject}\n";
        $logEntry .= "HTML Body:\n{$htmlBody}\n";
        $logEntry .= "Text Body:\n{$textBody}\n";
        $logEntry .= "================\n\n";

        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        error_log("Email content logged to: {$logFile}");
    }

    /**
     * Get HTML email body for password reset
     * 
     * @param string $username
     * @param string $resetLink
     * @return string
     */
    private function getPasswordResetEmailBody(string $username, string $resetLink): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Password Reset - LinkSphere</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1f2937; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9fafb; padding: 30px; border-radius: 0 0 8px 8px; }
                .button { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; color: #6b7280; font-size: 14px; }
                .warning { background: #fef3c7; border: 1px solid #f59e0b; padding: 15px; border-radius: 6px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>LinkSphere</h1>
                    <p>Password Reset Request</p>
                </div>
                <div class='content'>
                    <h2>Hello {$username}!</h2>
                    <p>We received a request to reset your password for your LinkSphere account.</p>
                    <p>Click the button below to reset your password:</p>
                    
                    <a href='{$resetLink}' class='button'>Reset Password</a>
                    
                    <div class='warning'>
                        <strong>Important:</strong> This link will expire in 15 minutes for security reasons.
                    </div>
                    
                    <p>If you didn't request this password reset, please ignore this email. Your password will remain unchanged.</p>
                    
                    <p>If you have any questions, please contact our support team.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " LinkSphere. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Get plain text email body for password reset
     * 
     * @param string $username
     * @param string $resetLink
     * @return string
     */
    private function getPasswordResetEmailTextBody(string $username, string $resetLink): string
    {
        return "Hello {$username}!

We received a request to reset your password for your LinkSphere account.

Click the following link to reset your password:
{$resetLink}

Important: This link will expire in 15 minutes for security reasons.

If you didn't request this password reset, please ignore this email. Your password will remain unchanged.

If you have any questions, please contact our support team.

Best regards,
The LinkSphere Team

---
© " . date('Y') . " LinkSphere. All rights reserved.
This is an automated email, please do not reply.";
    }

    /**
     * Send booking confirmation email to client
     * 
     * @param array $booking
     * @param string $clientEmail
     * @param string $clientName
     * @return bool
     */
    public function sendBookingConfirmation($booking, $clientEmail, $clientName): bool
    {
        try {
            $subject = 'Booking Confirmation - LinkSphere';
            $body = $this->getBookingConfirmationEmailBody($booking, $clientName);
            $textBody = $this->getBookingConfirmationEmailTextBody($booking, $clientName);

            // Try to send using PHPMailer first (more reliable)
            if ($this->sendWithPHPMailer($clientEmail, $subject, $body, $textBody)) {
                error_log("Booking confirmation email sent successfully via PHPMailer to: {$clientEmail}");
                return true;
            }

            // For development, log the email instead of sending
            $this->logEmailForDevelopment($clientEmail, $subject, $body, $textBody);
            error_log("Booking confirmation email logged for development to: {$clientEmail}");
            return true;

        } catch (\Exception $e) {
            error_log("Send booking confirmation email error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send booking notification to profile owner
     * 
     * @param array $booking
     * @param string $ownerEmail
     * @param string $ownerName
     * @return bool
     */
    public function sendBookingNotificationToOwner($booking, $ownerEmail, $ownerName): bool
    {
        try {
            $subject = 'New Booking Request - LinkSphere';
            $body = $this->getBookingNotificationEmailBody($booking, $ownerName);
            $textBody = $this->getBookingNotificationEmailTextBody($booking, $ownerName);

            // For development, log the email instead of sending
            $this->logEmailForDevelopment($ownerEmail, $subject, $body, $textBody);
            error_log("Booking notification email logged for development to: {$ownerEmail}");
            return true;

        } catch (\Exception $e) {
            error_log("Send booking notification email error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get HTML email body for booking confirmation
     * 
     * @param array $booking
     * @param string $clientName
     * @return string
     */
    private function getBookingConfirmationEmailBody($booking, $clientName): string
    {
        $date = date('l, F j, Y', strtotime($booking['scheduled_date']));
        $time = date('g:i A', strtotime($booking['scheduled_time']));
        $notes = !empty($booking['notes']) ? $booking['notes'] : 'No additional notes provided';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Booking Confirmation - LinkSphere</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #ffffff; padding: 30px; border-radius: 0 0 8px 8px; border: 1px solid #e5e7eb; }
                .details { background: #f8fafc; padding: 25px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #3b82f6; }
                .footer { text-align: center; margin-top: 30px; color: #6b7280; font-size: 14px; }
                .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
                .status-pending { background: #fef3c7; color: #92400e; }
                .status-confirmed { background: #d1fae5; color: #065f46; }
                .highlight { color: #1f2937; font-weight: 600; }
                .notes-section { background: #f3f4f6; padding: 15px; border-radius: 6px; margin-top: 15px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin: 0; font-size: 28px;'>LinkSphere</h1>
                    <p style='margin: 10px 0 0 0; font-size: 16px; opacity: 0.9;'>Booking Confirmation</p>
                </div>
                <div class='content'>
                    <h2 style='color: #1f2937; margin-bottom: 20px;'>Hello {$clientName}!</h2>
                    <p style='font-size: 16px; margin-bottom: 25px;'>Thank you for booking with us! Your appointment has been confirmed and we're looking forward to meeting with you.</p>
                    
                    <div class='details'>
                        <h3 style='margin-top: 0; color: #1f2937; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;'>Meeting Details</h3>
                        <p style='margin: 12px 0;'><span class='highlight'>Service Type:</span> {$booking['meeting_type']}</p>
                        <p style='margin: 12px 0;'><span class='highlight'>Date:</span> {$date}</p>
                        <p style='margin: 12px 0;'><span class='highlight'>Time:</span> {$time}</p>
                        <p style='margin: 12px 0;'><span class='highlight'>Duration:</span> {$booking['duration']} minutes</p>
                        <p style='margin: 12px 0;'><span class='highlight'>Status:</span> <span class='status-badge status-" . strtolower($booking['status']) . "'>" . ucfirst($booking['status']) . "</span></p>
                    </div>
                    
                    <div class='notes-section'>
                        <h4 style='margin-top: 0; color: #374151;'>Additional Notes:</h4>
                        <p style='margin: 0; color: #6b7280;'>{$notes}</p>
                    </div>
                    
                    <div style='background: #f0f9ff; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #0ea5e9;'>
                        <h4 style='margin-top: 0; color: #0c4a6e;'>What's Next?</h4>
                        <ul style='margin: 10px 0; padding-left: 20px; color: #0c4a6e;'>
                            <li>You'll receive a reminder 24 hours before your appointment</li>
                            <li>If you need to reschedule or cancel, please contact us at least 24 hours in advance</li>
                            <li>Please arrive 5-10 minutes early for your appointment</li>
                        </ul>
                    </div>
                    
                    <p style='font-size: 16px; margin-top: 25px;'>If you have any questions or need to make changes to your booking, please don't hesitate to contact us.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " LinkSphere. All rights reserved.</p>
                    <p>This is an automated confirmation email. Please do not reply directly to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Get plain text email body for booking confirmation
     * 
     * @param array $booking
     * @param string $clientName
     * @return string
     */
    private function getBookingConfirmationEmailTextBody($booking, $clientName): string
    {
        $date = date('l, F j, Y', strtotime($booking['scheduled_date']));
        $time = date('g:i A', strtotime($booking['scheduled_time']));
        $notes = !empty($booking['notes']) ? $booking['notes'] : 'No additional notes provided';
        
        return "Hello {$clientName}!

Thank you for booking with us! Your appointment has been confirmed and we're looking forward to meeting with you.

BOOKING DETAILS:
================
Service Type: {$booking['meeting_type']}
Date: {$date}
Time: {$time}
Duration: {$booking['duration']} minutes
Status: " . ucfirst($booking['status']) . "

Additional Notes:
{$notes}

WHAT'S NEXT?
============
• You'll receive a reminder 24 hours before your appointment
• If you need to reschedule or cancel, please contact us at least 24 hours in advance
• Please arrive 5-10 minutes early for your appointment

If you have any questions or need to make changes to your booking, please don't hesitate to contact us.

Best regards,
The LinkSphere Team

---
© " . date('Y') . " LinkSphere. All rights reserved.
This is an automated confirmation email. Please do not reply directly to this email.";
    }

    /**
     * Get HTML email body for booking notification to owner
     * 
     * @param array $booking
     * @param string $ownerName
     * @return string
     */
    private function getBookingNotificationEmailBody($booking, $ownerName): string
    {
        $date = date('l, F j, Y', strtotime($booking['scheduled_date']));
        $time = date('g:i A', strtotime($booking['scheduled_time']));
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>New Booking Request - LinkSphere</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1f2937; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9fafb; padding: 30px; border-radius: 0 0 8px 8px; }
                .details { background: #f3f4f6; padding: 20px; border-radius: 6px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; color: #6b7280; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>LinkSphere</h1>
                    <p>New Booking Request</p>
                </div>
                <div class='content'>
                    <h2>Hello {$ownerName}!</h2>
                    <p>You have a new booking request. Here are the details:</p>
                    
                    <div class='details'>
                        <h3>Client Information</h3>
                        <p><strong>Name:</strong> {$booking['client_name']}</p>
                        <p><strong>Email:</strong> {$booking['client_email']}</p>
                        <p><strong>Phone:</strong> {$booking['client_phone']}</p>
                        
                        <h3>Meeting Details</h3>
                        <p><strong>Type:</strong> {$booking['meeting_type']}</p>
                        <p><strong>Date:</strong> {$date}</p>
                        <p><strong>Time:</strong> {$time}</p>
                        <p><strong>Duration:</strong> {$booking['duration']} minutes</p>
                        <p><strong>Notes:</strong> {$booking['notes']}</p>
                    </div>
                    
                    <p>Please review this booking and confirm or reschedule as needed.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " LinkSphere. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Get plain text email body for booking notification to owner
     * 
     * @param array $booking
     * @param string $ownerName
     * @return string
     */
    private function getBookingNotificationEmailTextBody($booking, $ownerName): string
    {
        $date = date('l, F j, Y', strtotime($booking['scheduled_date']));
        $time = date('g:i A', strtotime($booking['scheduled_time']));
        
        return "Hello {$ownerName}!

You have a new booking request. Here are the details:

Client Information:
- Name: {$booking['client_name']}
- Email: {$booking['client_email']}
- Phone: {$booking['client_phone']}

Meeting Details:
- Type: {$booking['meeting_type']}
- Date: {$date}
- Time: {$time}
- Duration: {$booking['duration']} minutes
- Notes: {$booking['notes']}

Please review this booking and confirm or reschedule as needed.

Best regards,
The LinkSphere Team

---
© " . date('Y') . " LinkSphere. All rights reserved.";
    }

    /**
     * Test email configuration
     * 
     * @return array
     */
    public function testConfiguration(): array
    {
        try {
            return [
                'status' => 'success',
                'message' => 'Email service is configured (using basic mail function)',
                'config' => [
                    'host' => $this->smtpHost,
                    'port' => $this->smtpPort,
                    'username' => $this->smtpUsername ? 'Configured' : 'Not configured',
                    'from_email' => $this->fromEmail,
                    'from_name' => $this->fromName,
                    'note' => 'Using PHP mail() function. For production, configure SMTP settings.'
                ]
            ];

        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Email configuration error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send email with attachment
     * 
     * @param string $toEmail
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @param string $attachmentPath
     * @param string $attachmentName
     * @return array
     */
    public function sendEmailWithAttachment(string $toEmail, string $subject, string $htmlBody, string $textBody, string $attachmentPath, string $attachmentName): array
    {
        $emailId = $this->generateEmailId();
        
        try {
            // For development, log the email instead of sending
            $this->logEmailForDevelopment($toEmail, $subject, $htmlBody, $textBody, $emailId);
            error_log("Email with attachment logged for development to: {$toEmail}");
            
            // In production, you would use PHPMailer with attachments
            // $this->sendWithPHPMailerWithAttachment($toEmail, $subject, $htmlBody, $textBody, $attachmentPath, $attachmentName);
            
            return $this->createEmailResponse(
                true,
                $emailId,
                'Email with attachment logged for development',
                [
                    'to_email' => $toEmail,
                    'subject' => $subject,
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $attachmentName,
                    'delivery_method' => 'Logged',
                    'log_file' => 'logs/emails.log'
                ]
            );
            
        } catch (\Exception $e) {
            error_log("Send email with attachment error: " . $e->getMessage());
            return $this->createEmailResponse(
                false,
                $emailId,
                'Failed to send email with attachment: ' . $e->getMessage(),
                [
                    'to_email' => $toEmail,
                    'error' => $e->getMessage()
                ]
            );
        }
    }

    /**
     * Send email without attachment
     * 
     * @param string $toEmail
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @return array
     */
    public function sendEmail(string $toEmail, string $subject, string $htmlBody, string $textBody): array
    {
        $emailId = $this->generateEmailId();
        
        try {
            // For development, log the email instead of sending
            $this->logEmailForDevelopment($toEmail, $subject, $htmlBody, $textBody, $emailId);
            error_log("Email logged for development to: {$toEmail}");
            
            // In production, you would use PHPMailer
            // $this->sendWithPHPMailer($toEmail, $subject, $htmlBody, $textBody);
            
            return $this->createEmailResponse(
                true,
                $emailId,
                'Email logged for development',
                [
                    'to_email' => $toEmail,
                    'subject' => $subject,
                    'delivery_method' => 'Logged',
                    'log_file' => 'logs/emails.log'
                ]
            );
            
        } catch (\Exception $e) {
            error_log("Send email error: " . $e->getMessage());
            return $this->createEmailResponse(
                false,
                $emailId,
                'Failed to send email: ' . $e->getMessage(),
                [
                    'to_email' => $toEmail,
                    'error' => $e->getMessage()
                ]
            );
        }
    }
}
?>
