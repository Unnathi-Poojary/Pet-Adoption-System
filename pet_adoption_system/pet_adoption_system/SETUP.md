# Pet Adoption System - Setup Guide

## Quick Setup (5 Minutes)

### Prerequisites
- **XAMPP** installed and running (Apache + MySQL)
- **Web Browser**

### Installation Steps

#### 1. Install XAMPP
- Download from [https://www.apachefriends.org/](https://www.apachefriends.org/)
- Install and start **Apache** and **MySQL** services

#### 2. Setup Project
- Copy `pet_adoption_system` folder to `C:\xampp\htdocs\`
- Final path: `C:\xampp\htdocs\pet_adoption_system\`

#### 3. Create Database
- Open: `http://localhost/phpmyadmin`
- Create new database: `pet_adoption_system`

#### 4. Import Database
- Select the database
- Go to **SQL** tab
- Copy contents of `database/schema.sql`
- Paste and click **"Go"**

#### 5. Access Website
- Open: `http://localhost/pet_adoption_system`

## Login Credentials

### Admin Login
- **URL**: `http://localhost/pet_adoption_system/auth/admin_login.php`
- **Username**: `admin`
- **Password**: `admin123`

### User Registration
- **URL**: `http://localhost/pet_adoption_system/auth/register.php`
- Create new user accounts as needed

## What's Included

### Sample Data
- **12 Pets**: 6 dogs + 6 cats with detailed information
- **Admin Account**: Ready to use
- **Store Information**: Sample adoption center details

### Features Ready to Test
1. **Homepage**: Featured pets display
2. **User Registration/Login**: Create and login user accounts
3. **Pet Browsing**: Filter and search pets
4. **Adoption Process**: Complete adoption workflow
5. **Admin Panel**: Manage pets and adoptions

## Features Overview

### User Features
1. **Registration & Login**: Users can create accounts and log in
2. **Browse Pets**: View all available pets with filtering options
3. **Pet Details**: Detailed information about each pet
4. **Adoption Process**: Submit adoption requests
5. **User Dashboard**: Track adoption status and manage profile

### Admin Features
1. **Admin Dashboard**: Overview of system statistics
2. **Manage Pets**: View all pets, mark as sold/available
3. **Registration Status**: Toggle pet registration status
4. **View Adoptions**: Manage adoption requests and update statuses

## Testing the System

### Test User Registration and Login
1. Go to the registration page
2. Create a new user account
3. Log in with the new credentials
4. Verify you can access the user dashboard

### Test Pet Browsing and Adoption
1. Browse available pets
2. View pet details
3. Submit an adoption request (requires login)
4. Check the adoption appears in your dashboard

### Test Admin Functions
1. Log in as admin
2. View the admin dashboard
3. Manage pets (mark as sold/available)
4. Toggle pet registration status
5. View and update adoption statuses

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `config/database.php`
   - Verify the database `pet_adoption_system` exists

2. **Page Not Found (404)**
   - Ensure the project is in the correct htdocs directory
   - Check that Apache is running
   - Verify the URL is correct

3. **PHP Errors**
   - Check PHP error logs in XAMPP
   - Ensure PHP version is 7.4 or higher
   - Verify all required PHP extensions are enabled

4. **Images Not Loading**
   - The system uses placeholder images from Unsplash
   - Ensure internet connection for external images
   - Add custom pet images to `assets/images/` directory

### File Permissions
If you encounter permission issues:
- Ensure the web server has read access to all project files
- The `assets/images/` directory should be writable for image uploads

## Customization

### Adding Custom Pet Images
1. Add images to `assets/images/` directory
2. Update pet records in the database with the correct image path
3. Use relative paths like `assets/images/pet_name.jpg`

### Modifying Styles
- Edit `assets/css/style.css` to customize the appearance
- The system uses Bootstrap 5 for responsive design

### Adding Features
- Follow the existing code structure
- Use the utility functions in `includes/functions.php`
- Maintain security practices (CSRF tokens, input sanitization)

## Security Notes

1. **Change Default Admin Password**: After setup, change the admin password
2. **Database Security**: In production, use a strong MySQL password
3. **File Permissions**: Set appropriate file permissions for production
4. **HTTPS**: Use HTTPS in production environments

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review the code comments for implementation details
3. Ensure all prerequisites are properly installed

## Production Deployment

For production deployment:
1. Use a proper web hosting service
2. Configure SSL/HTTPS
3. Set strong database passwords
4. Enable PHP error logging
5. Optimize images and assets
6. Set up regular database backups
