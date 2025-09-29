# Admin Login Documentation

## How to Access Admin Panel

To access the admin panel, you need to log in with admin credentials:

**Username:** admin
**Password:** admin123

## Accessing Admin Panel

### Method 1: Through User Menu (After Login)
1. Navigate to `http://localhost/onlineshop/login.php`
2. Enter admin credentials:
   - Username: admin
   - Password: admin123
3. After successful login, click on your username in the top right corner
4. Select "Admin Dashboard" from the dropdown menu

### Method 2: Direct URL Access (After Login)
1. After logging in as admin, you can directly access:
   - Main Dashboard: `http://localhost/onlineshop/admin.php`
   - Orders Management: `http://localhost/onlineshop/admin-orders.php`
   - Users Management: `http://localhost/onlineshop/admin-users.php`
   - Products Management: `http://localhost/onlineshop/admin-products.php`

## Admin Panel Features

Once logged in as admin, you can access the following features:

1. **Dashboard** - Overview of users, products, and orders statistics
2. **Users Management** - View, edit, and delete user accounts
3. **Products Management** - Add, edit, and delete products
4. **Orders Management** - View, update status, and delete orders

## Security Notes

- For demonstration purposes, the admin password is set to a simple default value
- In a production environment, you should:
  1. Change the admin password immediately after first login
  2. Use a strong, complex password
  3. Implement additional security measures like two-factor authentication

## User Registration

Regular users who register through the registration page will automatically have 'user' role and will NOT have access to admin panel.