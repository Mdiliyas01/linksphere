# 🗄️ Database Connection Testing Guide

## 📋 Overview

This guide provides multiple ways to test your database connection for LinkSphere deployment on Hostinger.

## 🔧 Test Files Created

### 1. **test_db_connection.php** - Comprehensive Test
- **Purpose**: Detailed database connection analysis
- **Access**: `http://yourdomain.com/backend/test_db_connection.php`
- **Features**: 
  - Environment file check
  - PDO extension verification
  - Connection testing
  - Table structure analysis
  - File permissions check
  - JSON output for easy parsing

### 2. **quick_db_test.php** - Simple Test
- **Purpose**: Quick database connection verification
- **Access**: `http://yourdomain.com/backend/quick_db_test.php`
- **Features**:
  - Basic connection test
  - MySQL version check
  - Table listing
  - User count verification
  - HTML output for easy reading

### 3. **verify_db_setup.php** - Setup Verification
- **Purpose**: Verify complete database setup
- **Access**: `http://yourdomain.com/backend/verify_db_setup.php`
- **Features**:
  - Required tables check
  - Table structure verification
  - Data validation
  - Setup completion status

### 4. **test_connection.php** - Command Line Test
- **Purpose**: Command line database testing
- **Usage**: `php test_connection.php`
- **Features**:
  - Simple connection test
  - Basic table verification
  - Exit codes for automation

## 🚀 Testing Steps

### Step 1: Local Testing (Before Deployment)

```bash
# Navigate to backend directory
cd backend

# Test database connection
php test_connection.php

# Check environment file
cat .env
```

### Step 2: Hostinger Testing (After Deployment)

1. **Upload test files to Hostinger**
2. **Access via browser:**
   - `https://yourdomain.com/backend/quick_db_test.php`
   - `https://yourdomain.com/backend/test_db_connection.php`
   - `https://yourdomain.com/backend/verify_db_setup.php`

### Step 3: Environment Configuration

Ensure your `.env` file contains:

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_database_password

# Application Configuration
APP_ENV=production
APP_DEBUG=false
JWT_SECRET=your_strong_jwt_secret_key
```

## 🔍 Test Results Interpretation

### ✅ Success Indicators

- **Connection**: "Database connection successful"
- **Tables**: All required tables exist
- **Data**: Sample data is present
- **Permissions**: Upload directory is writable

### ❌ Common Issues & Solutions

#### Issue: "Environment file not found"
**Solution:**
```bash
# Create .env file from template
cp env.example .env
# Edit .env with your database credentials
```

#### Issue: "Database connection failed"
**Solutions:**
1. Check database credentials in `.env`
2. Verify database exists in Hostinger
3. Ensure MySQL service is running
4. Check user permissions

#### Issue: "PDO extension not available"
**Solution:**
- Contact Hostinger support to enable PDO
- Or use a different hosting provider

#### Issue: "Required tables missing"
**Solution:**
1. Import database schema
2. Run `database/schema.sql` in phpMyAdmin
3. Verify all tables are created

## 📊 Test Output Examples

### Successful Test Output:
```json
{
  "timestamp": "2024-01-15 10:30:00",
  "status": "PASS",
  "tests": {
    "env_file": {
      "status": "PASS",
      "message": "Environment file found"
    },
    "connection": {
      "status": "PASS",
      "message": "Database connection successful",
      "connection_time": "15.23ms"
    },
    "db_operations": {
      "status": "PASS",
      "message": "Database operations successful",
      "tables_count": 7
    }
  },
  "summary": {
    "total_tests": 8,
    "passed": 8,
    "failed": 0,
    "overall_status": "PASS"
  }
}
```

### Failed Test Output:
```json
{
  "status": "FAIL",
  "tests": {
    "connection": {
      "status": "FAIL",
      "error": "Access denied for user 'username'@'localhost'"
    }
  }
}
```

## 🛠️ Troubleshooting Commands

### Check Database Status:
```bash
# Test connection
php test_connection.php

# Check environment
cat .env | grep DB_

# Verify PHP extensions
php -m | grep pdo
```

### Hostinger Specific:
```bash
# Check if database exists
mysql -u username -p -e "SHOW DATABASES;"

# Test connection with credentials
mysql -u username -p -h localhost database_name
```

## 🔒 Security Notes

**IMPORTANT**: Remove test files after testing!

```bash
# Remove test files for security
rm backend/test_db_connection.php
rm backend/quick_db_test.php
rm backend/verify_db_setup.php
rm backend/test_connection.php
```

## 📱 Mobile Testing

Test database connection on mobile devices:
1. Access test URLs on mobile browser
2. Verify responsive design
3. Check touch interactions
4. Test on different screen sizes

## 🎯 Production Checklist

- ✅ Database connection successful
- ✅ All required tables exist
- ✅ User authentication works
- ✅ File uploads work
- ✅ API endpoints respond
- ✅ Mobile responsiveness verified
- ✅ SSL certificate active
- ✅ Test files removed

## 📞 Support

If you encounter issues:

1. **Check Hostinger Knowledge Base**
2. **Contact Hostinger Support**
3. **Verify database credentials**
4. **Check PHP error logs**
5. **Test with different credentials**

---

**Happy Testing! 🚀**

*LinkSphere - Your Digital Identity Hub*


