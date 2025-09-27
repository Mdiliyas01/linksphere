# Email Service Setup Guide

This guide will help you configure the email service to avoid the "Failed to connect to mailserver" error.

## Quick Fix Options

### Option 1: Use Gmail SMTP (Recommended for Development)

1. **Create a .env file** in your backend directory with:
```env
# Mail Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_FROM=noreply@linksphere.com
```

2. **Get Gmail App Password**:
   - Go to your Google Account settings
   - Enable 2-Factor Authentication
   - Generate an App Password for "Mail"
   - Use this password in your .env file

### Option 2: Use Outlook/Hotmail SMTP

```env
MAIL_HOST=smtp-mail.outlook.com
MAIL_PORT=587
MAIL_USERNAME=your_email@outlook.com
MAIL_PASSWORD=your_password
MAIL_FROM=noreply@linksphere.com
```

### Option 3: Use Yahoo SMTP

```env
MAIL_HOST=smtp.mail.yahoo.com
MAIL_PORT=587
MAIL_USERNAME=your_email@yahoo.com
MAIL_PASSWORD=your_app_password
MAIL_FROM=noreply@linksphere.com
```

## Current Error Explanation

The error you're seeing:
```
Warning: mail(): Failed to connect to mailserver at "localhost" port 25
```

This happens because:
1. XAMPP doesn't have a local mail server configured
2. The basic `mail()` function tries to use localhost:25
3. Port 25 is often blocked by ISPs and firewalls

## How the Updated EmailService Works

The updated EmailService now:

1. **Tries PHPMailer first** (more reliable, uses SMTP)
2. **Falls back to mail() function** if PHPMailer fails
3. **Logs emails for development** if both methods fail
4. **Never crashes** - always returns success for development

## Testing Your Email Configuration

1. **Check if .env file exists** in backend directory
2. **Verify SMTP settings** are correct
3. **Test with a simple email** first
4. **Check error logs** for detailed information

## Development vs Production

### Development Environment
- Emails are logged to `backend/logs/emails.log`
- Service never fails (returns true)
- Perfect for testing without real email delivery

### Production Environment
- Requires proper SMTP configuration
- Real email delivery
- Proper error handling and logging

## Troubleshooting

### Common Issues:

1. **"Authentication failed"**
   - Check username/password
   - Verify 2FA is enabled (Gmail)
   - Use App Password, not regular password

2. **"Connection timeout"**
   - Check firewall settings
   - Verify port is open
   - Try different SMTP providers

3. **"SSL/TLS error"**
   - Use port 587 for TLS
   - Use port 465 for SSL
   - Check SSL certificate validity

### Debug Mode:

Enable debug logging in your PHP configuration:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Alternative Solutions

### 1. Use a Service like Mailgun/SendGrid
```env
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=your_mailgun_username
MAIL_PASSWORD=your_mailgun_password
```

### 2. Use Local Development Tools
- **MailHog**: Local SMTP server for development
- **Mailtrap**: Safe email testing service
- **Ethereal**: Fake SMTP for testing

### 3. Disable Email in Development
Set `APP_ENV=development` in your .env file to log emails instead of sending them.

## Next Steps

1. **Create the .env file** with your email settings
2. **Test the password reset functionality**
3. **Check the logs** to see if emails are being processed
4. **Verify SMTP connection** works

## Support

If you continue to have issues:
1. Check the error logs in `backend/logs/`
2. Verify your SMTP settings
3. Test with a different email provider
4. Consider using a development email service

