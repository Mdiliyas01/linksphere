# LinkSphere Production Deployment Guide

## 🌐 Production URLs

- **Frontend Application:** `https://qr.dzyte.com`
- **Backend API:** `https://qr.dzyte.com/backend`
- **Public Profiles:** `https://qr.dzyte.com/u/username`
- **QR Codes:** Generate URLs pointing to `https://qr.dzyte.com/u/username`

## 📁 File Structure for Production

```
your-domain.com/
├── frontend/                    # React build files
│   ├── .htaccess              # Frontend routing & security
│   ├── index.html
│   ├── assets/
│   └── ... (other build files)
├── backend/                     # PHP API
│   ├── .htaccess              # Backend routing & security
│   ├── index.php
│   ├── app/
│   ├── config/
│   ├── .env                   # Production environment
│   └── ... (other PHP files)
└── uploads/                    # User uploads (optional)
```

## 🔧 Required Files

### 1. Frontend .htaccess
**Location:** `frontend/.htaccess` (copy to `frontend/dist/.htaccess` after build)
- ✅ **SPA Routing:** Redirects all requests to `index.html`
- ✅ **Security Headers:** XSS protection, clickjacking prevention
- ✅ **Caching:** Optimized cache headers for static assets
- ✅ **Compression:** Gzip compression for better performance

### 2. Backend .htaccess
**Location:** `backend/.htaccess`
- ✅ **API Routing:** Clean URLs like `/api/auth/login`
- ✅ **Security:** Prevents access to sensitive files
- ✅ **CORS Headers:** Handles cross-origin requests
- ✅ **Rate Limiting:** Basic protection against abuse

### 3. Environment Configuration
**Location:** `backend/.env`
```env
# Database Configuration
DB_HOST=your_production_db_host
DB_NAME=linksphere
DB_USER=your_production_db_user
DB_PASS=your_production_db_password

# JWT Configuration
JWT_SECRET=your_strong_production_jwt_secret_key
JWT_EXPIRY=3600

# App Configuration
APP_URL=https://qr.dzyte.com
APP_NAME=LinkSphere
APP_ENV=production

# Mail Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_production_email@gmail.com
MAIL_PASSWORD=your_production_app_password
MAIL_FROM=noreply@qr.dzyte.com

# File Upload
UPLOAD_MAX_SIZE=5242880
ALLOWED_EXTENSIONS=jpg,jpeg,png,gif,webp
```

## 🚀 Deployment Steps

### 1. Build Frontend
```bash
cd frontend
npm install
npm run build
```

### 2. Prepare Backend
```bash
cd backend
# Copy .env.production.example to .env
cp .env.production.example .env
# Edit .env with your production values
```

### 3. Upload Files
- Upload `frontend/dist/` contents to your domain root
- Upload `backend/` folder to your domain
- Copy `frontend/.htaccess` to your domain root
- Copy `backend/.htaccess` to your backend folder

### 4. Configure Web Server

#### Apache Configuration
```apache
# Virtual Host Configuration
<VirtualHost *:80>
    ServerName qr.dzyte.com
    DocumentRoot /path/to/your/domain
    
    # Frontend routing
    <Directory "/path/to/your/domain">
        AllowOverride All
        Require all granted
    </Directory>
    
    # Backend API
    <Directory "/path/to/your/domain/backend">
        AllowOverride All
        Require all granted
    </Directory>
    
    # Redirect HTTP to HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName qr.dzyte.com
    DocumentRoot /path/to/your/domain
    
    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /path/to/your/certificate.crt
    SSLCertificateKeyFile /path/to/your/private.key
    
    # Same directory configuration as above
</VirtualHost>
```

#### Nginx Configuration
```nginx
server {
    listen 80;
    server_name qr.dzyte.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl;
    server_name qr.dzyte.com;
    root /path/to/your/domain;
    index index.html;

    # SSL Configuration
    ssl_certificate /path/to/your/certificate.crt;
    ssl_certificate_key /path/to/your/private.key;

    # Frontend routing
    location / {
        try_files $uri $uri/ /index.html;
    }

    # Backend API
    location /backend {
        alias /path/to/your/domain/backend;
        try_files $uri $uri/ /backend/index.php?$query_string;
    }

    # API proxy
    location /api {
        rewrite ^/api/(.*)$ /backend/$1 last;
    }
}
```

## 🔒 Security Checklist

- ✅ **HTTPS Enabled:** All traffic encrypted
- ✅ **Environment Variables:** Sensitive data in `.env` file
- ✅ **File Permissions:** Proper permissions on sensitive files
- ✅ **CORS Configured:** Only allowed origins can access API
- ✅ **Rate Limiting:** Protection against abuse
- ✅ **Security Headers:** XSS, clickjacking protection
- ✅ **File Access:** Sensitive files blocked from direct access

## 🧪 Testing Production URLs

### 1. Test Frontend
```bash
curl -I https://qr.dzyte.com
# Should return 200 OK
```

### 2. Test Backend API
```bash
curl -I https://qr.dzyte.com/backend/api
# Should return 200 OK with API response
```

### 3. Test Public Profile
```bash
curl -I https://qr.dzyte.com/u/testuser
# Should return 200 OK with profile data
```

### 4. Test QR Code Generation
```bash
curl -X GET https://qr.dzyte.com/backend/api/profile/qr-code \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
# Should return QR code data with correct URLs
```

## 📊 Performance Optimization

- ✅ **Gzip Compression:** Enabled in both .htaccess files
- ✅ **Browser Caching:** Optimized cache headers
- ✅ **Asset Optimization:** Vite build optimization
- ✅ **CDN Ready:** Static assets can be served from CDN

## 🐛 Troubleshooting

### Common Issues:
1. **404 on refresh:** Check frontend .htaccess SPA routing
2. **API not working:** Check backend .htaccess and CORS
3. **Images not loading:** Check uploads directory permissions
4. **QR codes wrong URL:** Check APP_URL in .env file

### Debug Commands:
```bash
# Check .htaccess syntax
apache2ctl configtest

# Check PHP errors
tail -f /var/log/apache2/error.log

# Test URL rewriting
curl -v https://qr.dzyte.com/api/auth/login
```

## ✅ Production Checklist

- [ ] Frontend built and deployed
- [ ] Backend uploaded with .env configured
- [ ] .htaccess files in place
- [ ] SSL certificate installed
- [ ] Database configured
- [ ] Email settings configured
- [ ] All URLs tested
- [ ] Security headers verified
- [ ] Performance optimized
- [ ] Monitoring set up
