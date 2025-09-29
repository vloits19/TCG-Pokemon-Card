# VYSTRIX - Online Shop Application

A complete online store application built with PHP, MySQL, and Bootstrap with a modern, responsive design.

## Features

1. **Product Catalog**
   - Home page with attractive product listings
   - Product detail pages with image gallery and fullscreen view
   - Responsive design that works on all devices

2. **User Management**
   - User registration with complete form (name, username, email, phone, address, etc.)
   - User login/logout functionality
   - Session-based authentication

3. **Shopping Cart**
   - Add products to cart
   - View cart contents with quantity adjustment
   - Redirect to registration for unauthenticated users

4. **Admin Dashboard**
   - Comprehensive admin panel with views for users, products, and orders
   - Statistics overview with visual cards
   - Tabbed interface for easy navigation

## Enhanced Design Features

- Modern, responsive Bootstrap 5 design
- Attractive color scheme with gradient accents
- Smooth animations and hover effects
- Clean, intuitive user interface
- Professional typography with Google Fonts (Poppins)
- Responsive layout for all device sizes
- Interactive elements with visual feedback
- Custom logo integration (favicon, navbar, footer)

## Setup Instructions

1. **Database Setup**
   - Create a MySQL database named `onlineshop`
   - Run the SQL script in `database.sql` to create tables and sample data

2. **Web Server**
   - Place all files in your web server directory (e.g., XAMPP's htdocs folder)
   - Access the application through your web browser

3. **Configuration**
   - Update `config.php` with your database credentials if different from defaults

## File Structure

```
onlineshop/
├── config.php              # Database configuration
├── database.sql            # Database schema and sample data
├── index.php               # Home page with product listings
├── product.php             # Product detail page
├── cart.php                # Shopping cart
├── register.php            # User registration
├── login.php               # User login
├── logout.php              # User logout
├── admin.php               # Admin dashboard
├── assets/
│   ├── img/                # Product images
│   └── logo/               # Logo files
├── DATABASE_SETUP.md       # Database setup instructions
└── README.md               # This file
```

## Usage

1. Visit the home page to browse products
2. Click on a product to view details
3. Add products to cart (requires login/registration)
4. Register for a new account or login with existing credentials
5. Admin dashboard accessible at `admin.php`

## Default Sample Products

- Product 1: Rp 449.850 (img_1.jpg)
- Product 2: Rp 599.850 (img_2.jpg)
- Product 3: Rp 749.850 (img_3.jpg)
- Product 4: Rp 899.850 (img_4.jpg)
- Product 5: Rp 1.049.850 (img_5.jpg)

## Branding

- Brand name: VYSTRIX
- Logo: assets/logo/logo.png
- Favicon: assets/logo/logo.png

## Design Elements

- Modern gradient color scheme (primary: #4361ee, secondary: #3f37c9)
- Responsive grid layout for product listings
- Attractive product cards with hover effects
- Clean navigation with dropdown menus
- Professional footer with multiple columns
- Interactive elements with visual feedback
- Consistent typography and spacing