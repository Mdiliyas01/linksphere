# LinkSphere 🌐

A comprehensive web-based application that allows users (individuals or organizations) to create custom public profiles, showcasing their social links, bios, collaborations, and more.

## 🎯 Features

- **Custom Public Profiles** - Showcase social links, bios, and collaborations
- **Profile Analytics** - Deep insights and timeline reporting
- **QR Code Generation** - Real-time QR codes for profiles
- **Team Access** - Multi-user access with role-based permissions
- **Subscription Plans** - Free, Pro, and Premium tiers
- **Booking Integration** - Calendly-style appointment system
- **Mobile-First Design** - Responsive design optimized for all devices

## 🏗️ Architecture

- **Frontend**: React + Vite + TypeScript
- **Backend**: PHP (MVC Architecture)
- **Database**: MySQL
- **Authentication**: JWT + Role-based access control

## 📁 Project Structure

```
linksphere/
├── frontend/                 # React + Vite + TypeScript
├── backend/                  # PHP MVC Backend
│   ├── app/
│   │   ├── controllers/      # Controllers
│   │   ├── models/          # Data models
│   │   ├── views/           # View templates
│   │   └── middleware/      # Authentication & validation
│   ├── config/              # Database & app configuration
│   ├── public/              # Public assets & index.php
│   └── routes/              # API routes
├── database/                 # SQL scripts & migrations
└── docs/                    # Documentation
```

## 🚀 Quick Start

### Prerequisites
- Node.js 18+
- PHP 8.0+
- MySQL 8.0+
- XAMPP (for local development)

### Backend Setup
1. Navigate to `backend/` directory
2. Copy `.env.example` to `.env` and configure database
3. Run `composer install`
4. Start PHP server: `php -S localhost:8000 -t public/`

### Frontend Setup
1. Navigate to `frontend/` directory
2. Run `npm install`
3. Run `npm run dev`

### Database Setup
1. Create MySQL database
2. Import `database/schema.sql`
3. Update database credentials in `.env`

## 📋 Modules

1. **Authentication** - Login/Signup with JWT
2. **Subscription** - Pricing tiers and billing
3. **Home** - Landing page with features
4. **Profile** - Custom profile creation and management
5. **Account** - Settings and subscription management
6. **Analytics** - Reports and insights
7. **Booking** - Calendar integration
8. **Support** - Helpdesk and live chat
9. **Team** - Multi-user management

## 🔧 Development

- Backend API endpoints follow RESTful conventions
- Frontend uses modern React patterns with TypeScript
- Mobile-first responsive design
- JWT-based authentication with role-based access control

## 📱 Mobile Optimization

The application is designed with a mobile-first approach, ensuring optimal user experience across all devices with responsive design principles.

---

Built with ❤️ for the digital identity revolution
