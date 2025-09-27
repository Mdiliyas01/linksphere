# LinkSphere Setup Guide 🚀

## Prerequisites

- **Node.js 18+** - [Download here](https://nodejs.org/)
- **PHP 8.0+** - [Download here](https://php.net/downloads.php)
- **MySQL 8.0+** - [Download here](https://dev.mysql.com/downloads/mysql/)
- **XAMPP** (recommended for Windows) - [Download here](https://www.apachefriends.org/)

## Quick Start

### 1. Clone and Setup Backend

```bash
# Navigate to backend directory
cd backend

# Install PHP dependencies
composer install

# Copy environment file
cp env.example .env

# Edit .env file with your database credentials
# Update DB_HOST, DB_NAME, DB_USER, DB_PASS
```

### 2. Setup Database

```bash
# Start MySQL service
# Create database
mysql -u root -p
CREATE DATABASE linksphere;

# Import schema
mysql -u root -p linksphere < ../database/schema.sql
```

### 3. Setup Frontend

```bash
# Navigate to frontend directory
cd ../frontend

# Install Node.js dependencies
npm install

# Start development server
npm run dev
```

### 4. Start Backend Server

```bash
# In backend directory
php -S localhost:8000 -t public/
```

## Project Structure

```
linksphere/
├── backend/                 # PHP MVC Backend
│   ├── app/
│   │   ├── controllers/    # API Controllers
│   │   ├── models/         # Data Models
│   │   └── middleware/     # JWT Auth
│   ├── config/             # Database config
│   ├── public/             # Entry point
│   └── composer.json       # PHP dependencies
├── frontend/               # React + TypeScript
│   ├── src/
│   │   ├── components/     # Reusable components
│   │   ├── pages/          # Page components
│   │   ├── contexts/       # React contexts
│   │   └── services/       # API services
│   ├── package.json        # Node dependencies
│   └── tailwind.config.js  # CSS framework
└── database/               # SQL schema
```

## Features Implemented

✅ **Authentication System**
- JWT-based authentication
- User registration and login
- Protected routes

✅ **User Management**
- User profiles and settings
- Role-based access control
- Subscription plans

✅ **Profile Management**
- Custom profile creation
- Social media links
- Collaborations showcase
- Mobile-first design

✅ **Dashboard**
- Overview statistics
- Quick actions
- Recent activity

✅ **Analytics & Reports**
- Profile performance metrics
- Visitor insights
- Geographic data

✅ **Booking System**
- Calendar integration
- Appointment management
- Booking settings

✅ **Support System**
- Helpdesk tickets
- FAQ management
- Contact forms

✅ **Team Management**
- Member invitations
- Role permissions
- Team activity tracking

## API Endpoints

### Authentication
- `POST /auth/register` - User registration
- `POST /auth/login` - User login
- `GET /auth/profile` - Get user profile
- `PUT /auth/profile` - Update user profile

### Protected Routes
All dashboard routes require valid JWT token in Authorization header:
`Authorization: Bearer <token>`

## Development

### Backend Development
```bash
cd backend
composer install
php -S localhost:8000 -t public/
```

### Frontend Development
```bash
cd frontend
npm install
npm run dev
```

### Database Changes
```bash
# Update schema
mysql -u root -p linksphere < database/schema.sql
```

## Mobile-First Design

The application is built with a mobile-first approach:
- Responsive design for all screen sizes
- Mobile-optimized navigation
- Touch-friendly interactions
- Mobile preview functionality

## Next Steps

1. **Implement Real-time Features**
   - WebSocket for live chat
   - Real-time notifications
   - Live analytics updates

2. **Add Advanced Features**
   - QR code generation
   - Custom CSS themes
   - API rate limiting
   - File upload handling

3. **Enhance Security**
   - Two-factor authentication
   - Email verification
   - Password reset functionality
   - Rate limiting

4. **Performance Optimization**
   - Database indexing
   - Caching strategies
   - Image optimization
   - CDN integration

## Troubleshooting

### Common Issues

1. **Composer not found**
   - Install Composer: https://getcomposer.org/download/

2. **MySQL connection failed**
   - Check if MySQL service is running
   - Verify database credentials in .env

3. **Node modules not found**
   - Run `npm install` in frontend directory

4. **Port already in use**
   - Change port in vite.config.ts or use different port for PHP server

### Support

For issues and questions:
- Check the README.md file
- Review error logs in browser console
- Verify all dependencies are installed
- Ensure services are running on correct ports

## Deployment

### Production Setup

1. **Backend**
   - Use production web server (Apache/Nginx)
   - Set APP_ENV=production in .env
   - Configure SSL certificates
   - Set up proper database credentials

2. **Frontend**
   - Build production version: `npm run build`
   - Deploy to CDN or web server
   - Update API base URL for production

3. **Database**
   - Use production MySQL instance
   - Set up regular backups
   - Configure proper security settings

---

**Happy Coding! 🎉**

LinkSphere - Your Digital Identity Hub
