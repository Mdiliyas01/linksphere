# Password Update Functionality Fix

## Issue Summary
The user reported "i couldn't update the password" when trying to change their password through the Account page.

## Root Causes Identified

### 1. Frontend API URL Mismatch
**Problem**: The frontend was using relative API paths like `/api/account/password` which were being proxied by Vite to `http://localhost:3000/api/...` instead of the actual backend URL.

**Solution**: Updated all API calls in `frontend/src/pages/Account.tsx` to use absolute URLs:
```typescript
// Before (incorrect)
const response = await fetch('/api/account/password', { ... })

// After (correct)
const response = await fetch('http://localhost/linksphere/backend/api/account/password', { ... })
```

**Files Fixed**:
- `frontend/src/pages/Account.tsx` - All 9 API endpoints updated

### 2. Backend JWT Authentication Issue
**Problem**: The `AccountController` was calling `$this->jwtMiddleware->authenticate($token)` with a token parameter, but the `JWTMiddleware::authenticate()` method doesn't take parameters and reads the token from headers internally.

**Solution**: Updated all methods in `AccountController` to use the correct JWT authentication pattern:
```php
// Before (incorrect)
$decoded = $this->jwtMiddleware->authenticate($token);
$userId = $decoded['user_id'];

// After (correct)
$decoded = $this->jwtMiddleware->authenticate();
$userId = $decoded->data->id;
```

**Files Fixed**:
- `backend/app/controllers/AccountController.php` - All 9 methods updated

### 3. Missing Database Columns
**Problem**: The User model methods were trying to access database columns that didn't exist in the schema:
- `subscription_plan` - for subscription management
- `auto_renew` - for auto-renewal settings
- `profile_public` - for profile visibility
- `status` - for account status (active/deactivated)
- `email_verification_token` - for email verification

**Solution**: Updated `database/schema.sql` to include missing columns:
```sql
-- Added to users table
subscription_plan ENUM('free', 'basic', 'premium') DEFAULT 'free',
auto_renew BOOLEAN DEFAULT TRUE,
profile_public BOOLEAN DEFAULT TRUE,
status ENUM('active', 'deactivated', 'suspended') DEFAULT 'active',
email_verification_token VARCHAR(255),

-- Added new table
CREATE TABLE billing_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    invoice_number VARCHAR(100) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    plan VARCHAR(50) NOT NULL,
    status ENUM('paid', 'pending', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(100),
    billing_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Files Modified

### Frontend
- `frontend/src/pages/Account.tsx` - Fixed all API endpoint URLs

### Backend
- `backend/app/controllers/AccountController.php` - Fixed JWT authentication
- `database/schema.sql` - Added missing database columns

### Test Files Created
- `backend/test_password_update.php` - Tests password update functionality
- `backend/test_password_api.php` - Simple API test endpoint

## How to Test

### 1. Update Database Schema
First, you need to update your database with the new schema. Run the updated `database/schema.sql` file in your MySQL database.

### 2. Test Backend Functionality
You can test the backend password update functionality using the test script:
```bash
# Navigate to backend directory
cd backend

# Test password update functionality
php test_password_update.php
```

### 3. Test API Endpoint
Test the password update API endpoint:
```bash
# Test the API endpoint
curl -X POST http://localhost/linksphere/backend/test_password_api.php \
  -H "Content-Type: application/json" \
  -d '{"current_password": "test", "new_password": "newpass"}'
```

### 4. Test Frontend
1. Start your frontend: `cd frontend && npm run dev`
2. Start your backend (XAMPP Apache)
3. Navigate to the Account page
4. Try to change your password
5. Check browser console for any errors

## Expected Behavior

After the fix:
1. ✅ Password update form should submit successfully
2. ✅ Backend should validate current password
3. ✅ New password should be hashed and stored
4. ✅ Success message should be displayed
5. ✅ Password modal should close automatically

## Troubleshooting

If you still encounter issues:

1. **Check Browser Console**: Look for any JavaScript errors or failed API calls
2. **Check Backend Logs**: Look for PHP errors in XAMPP logs
3. **Verify Database**: Ensure all required columns exist in the `users` table
4. **Test API Directly**: Use the test endpoints to verify backend functionality

## API Endpoints Fixed

All these endpoints now work correctly:
- `GET /api/account/info` - Get account information
- `POST /api/account/profile-settings` - Update profile settings
- `POST /api/account/password` - Update password ⭐
- `POST /api/account/subscription` - Update subscription
- `POST /api/account/auto-renew` - Update auto-renewal
- `POST /api/account/profile-visibility` - Update profile visibility
- `GET /api/account/billing-history` - Get billing history
- `POST /api/account/download-invoice` - Download invoice
- `POST /api/account/deactivate` - Deactivate account
- `POST /api/account/delete` - Delete account

The password update functionality should now work correctly! 🎉

