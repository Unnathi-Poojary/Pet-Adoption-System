# Pet Adoption System

A comprehensive web application for pet adoption management built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

### User Features
- **User Registration & Login** - Secure user account management
- **Pet Browsing** - Advanced filtering by species, size, age with search functionality
- **Pet Details** - Comprehensive pet information with high-quality images
- **Adoption Process** - Complete adoption workflow with store integration
- **User Dashboard** - Track adoption status and manage profile

### Admin Features
- **Admin Dashboard** - System overview with real-time statistics
- **Pet Management** - Complete pet inventory management
- **Registration Tracking** - Monitor registered vs non-registered pets
- **Adoption Management** - Process and track all adoption requests
- **Status Updates** - Update adoption statuses (Pending → Confirmed → Completed)

## Project Structure

```
pet_adoption_system/
├── index.php                    # Homepage with featured pets
├── README.md                    # Project documentation
├── SETUP.md                     # Installation guide
├── config/
│   └── database.php            # Database connection
├── includes/
│   ├── header.php              # Common header with navigation
│   ├── footer.php              # Common footer
│   └── functions.php           # Utility functions
├── auth/
│   ├── login.php               # User login
│   ├── register.php            # User registration
│   ├── admin_login.php         # Admin login
│   └── logout.php              # Logout functionality
├── user/
│   ├── dashboard.php           # User dashboard
│   ├── pets.php                # Browse available pets
│   ├── pet_details.php         # Individual pet details
│   ├── adopt.php               # Pet adoption process
│   └── update_profile.php      # Update user profile
├── admin/
│   ├── dashboard.php           # Admin dashboard with statistics
│   ├── pets.php                # Manage all pets
│   ├── adoptions.php           # View and manage adoptions
│   └── update_adoption.php     # Update adoption statuses
├── assets/
│   ├── css/style.css           # Main stylesheet
│   ├── js/script.js            # JavaScript functionality
│   └── images/                 # Pet images directory
│       ├── dog/                # Dog images (1.jpg to 6.jpg)
│       └── cat/                # Cat images (1.jpg to 6.jpg)
└── database/
    └── schema.sql              # Database schema with sample data
```

## Quick Setup

### Prerequisites
- XAMPP (or similar LAMP/WAMP stack)
- Web browser

### Installation Steps

1. **Install XAMPP** and start Apache + MySQL services

2. **Copy project** to `htdocs/pet_adoption_system/`

3. **Create database**:
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database named: `pet_adoption_system`

4. **Import database**:
   - Select the database
   - Go to SQL tab
   - Copy and paste contents of `database/schema.sql`
   - Click "Go" to execute

5. **Add pet images** (optional):
   - Place 6 dog images in `assets/images/dog/` (named 1.jpg to 6.jpg)
   - Place 6 cat images in `assets/images/cat/` (named 1.jpg to 6.jpg)

6. **Access the website**: `http://localhost/pet_adoption_system`

## Default Login Credentials

### Admin Access
- **URL**: `http://localhost/pet_adoption_system/auth/admin_login.php`
- **Username**: `admin`
- **Password**: `admin123`

### User Access
- Users can register at: `http://localhost/pet_adoption_system/auth/register.php`

## Database Schema

### Tables
1. **users** - User accounts and profiles
2. **admin** - Admin accounts
3. **pets** - Pet information (12 sample pets included)
4. **adoptions** - Adoption records and status
5. **store_info** - Adoption center information

## Sample Data Included

- **12 Pets**: 6 dogs and 6 cats with detailed information
- **Admin user**: Ready-to-use admin account
- **Store information**: Sample adoption center details
- **Mixed registration status**: Some pets registered, some not

## Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend**: PHP with PDO
- **Database**: MySQL
- **Security**: CSRF protection, input sanitization
- **Responsive**: Mobile-friendly design
