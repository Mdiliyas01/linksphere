# 🚀 Complete Email Setup Guide for LinkSphere

## 📧 Current Status
- ✅ Email service is configured
- ✅ From email: `mohamediliyas0911@gmail.com`
- ✅ From name: `LinkSphere`
- ❌ **PHPMailer not installed** (Composer dependencies missing)
- ❌ **SMTP credentials not set**

## 🔧 Step 1: Install Composer Dependencies

### Option A: Install Composer (Recommended)
1. Download Composer from: https://getcomposer.org/download/
2. Install it on your system
3. Run: `composer install` in the backend directory

### Option B: Download Composer.phar
1. Download: https://getcomposer.org/composer.phar
2. Place it in your backend directory
3. Run: `php composer.phar install`

## 🔑 Step 2: Set Gmail App Password

### For Gmail SMTP to work:
1. **Enable 2-Factor Authentication** on your Google account
2. **Generate App Password**:
   - Go to: https://myaccount.google.com/security
   - Click "2-Step Verification"
   - Click "App passwords"
   - Select "Mail" and "Other (Custom name)"
   - Name it "LinkSphere"
   - Copy the 16-character password

## 📝 Step 3: Update EmailService.php

Replace this line in `backend/app/services/EmailService.php`:
```php
$this->smtpPassword = $this->smtpPassword ?: 'your_gmail_app_password_here';
```

With your actual app password:
```php
$this->smtpPassword = $this->smtpPassword ?: 'abcd efgh ijkl mnop';
```

## 🧪 Step 4: Test Email Sending

After completing the above steps, run:
```bash
php test_email_config.php
```

## 📊 Expected Results

### Before Setup:
- Emails are only logged to `logs/emails.log`
- No actual emails sent to inbox

### After Setup:
- Emails sent via Gmail SMTP
- Emails appear in recipient's inbox
- API returns email ID and delivery confirmation

## 🔍 Troubleshooting

### If emails still don't send:
1. **Check Gmail App Password** - Must be 16 characters
2. **Verify 2FA is enabled** on Google account
3. **Check error logs** in `logs/` directory
4. **Ensure PHPMailer is installed** via Composer

### Common Issues:
- **"Invalid credentials"** → Check App Password
- **"PHPMailer not available"** → Run `composer install`
- **"Connection failed"** → Check firewall/network settings

## 🎯 Quick Test

To test if everything is working:
1. Complete the setup steps above
2. Call the forgot-password API: `POST /api/auth/forgot-password`
3. Check your email inbox for the password reset email
4. Verify the API response includes `email_id` and `delivery_method: "SMTP"`

## 📞 Support

If you encounter issues:
1. Check the error logs in `backend/logs/`
2. Verify Composer dependencies are installed
3. Ensure Gmail App Password is correct
4. Test with a simple email first

---

**Status**: Ready for setup - Follow steps 1-4 above to enable real email delivery! 🚀
