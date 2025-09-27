# GD Extension Setup Guide

## Issue
The profile photo upload feature is failing with the error:
```
Fatal error: Call to undefined function App\Controllers\imagecreatefromjpeg()
```

This happens because the GD (Graphics Draw) extension is not enabled in PHP.

## Solution

### For XAMPP Users:

1. **Locate php.ini file**
   - Navigate to: `C:\xampp\php\php.ini`
   - Or find it by running: `php --ini` in command prompt

2. **Enable GD extension**
   - Open `php.ini` in a text editor (as administrator)
   - Search for: `;extension=gd`
   - Remove the semicolon to uncomment: `extension=gd`
   - Save the file

3. **Restart Apache**
   - Open XAMPP Control Panel
   - Stop Apache
   - Start Apache again

4. **Verify installation**
   - Run: `php test_gd_extension.php` in the backend directory
   - You should see "✅ GD extension is loaded"

### For Other Environments:

#### Ubuntu/Debian:
```bash
sudo apt-get update
sudo apt-get install php-gd
sudo systemctl restart apache2
```

#### CentOS/RHEL:
```bash
sudo yum install php-gd
sudo systemctl restart httpd
```

#### Windows (non-XAMPP):
- Download the appropriate GD DLL for your PHP version
- Place it in the PHP extensions directory
- Add `extension=gd` to php.ini
- Restart your web server

## What GD Extension Provides

The GD extension enables PHP to:
- Create and manipulate images
- Resize and crop images
- Convert between image formats (JPEG, PNG, GIF, WebP)
- Apply filters and effects
- Generate thumbnails

## Fallback Behavior

If GD is not available, the profile photo upload will still work, but:
- Images won't be optimized (resized/compressed)
- Original file size will be preserved
- No automatic cropping to square format
- Performance may be slower for large images

## Testing

After enabling GD, test the profile photo upload feature:
1. Go to your profile page
2. Try uploading a profile photo
3. Check that the image is properly optimized and displayed

## Troubleshooting

If you still get errors after enabling GD:

1. **Check PHP version compatibility**
   - Ensure your GD extension matches your PHP version

2. **Verify extension loading**
   - Run: `php -m | grep gd`
   - Should show "gd" in the output

3. **Check web server configuration**
   - Ensure Apache/Nginx is configured to use the correct php.ini

4. **Clear browser cache**
   - Sometimes cached errors persist

## Support

If you continue to have issues:
1. Check the PHP error logs
2. Run the test script: `php test_gd_extension.php`
3. Verify your XAMPP installation is complete and up-to-date
