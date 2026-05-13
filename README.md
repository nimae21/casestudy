# POS System

A Point of Sale system for small retail management with real-time capabilities.

## Setup Instructions

1. Install XAMPP and start Apache and MySQL.

2. Map "casestudy" to localhost in your hosts file (C:\Windows\System32\drivers\etc\hosts): add `127.0.0.1 casestudy`

3. Configure PHP port to 3306 in XAMPP.

4. Install Composer if not installed.

5. Run `composer install` in the project root.

6. Copy .env.example to .env and fill in your database and Pusher credentials.

7. Import database.sql into your MySQL database.

8. Access the system at http://casestudy/dashboard/CASESTUDY/

## Features

- User authentication with Bcrypt hashing
- Product management (CRUD)
- Point of Sale with cart
- Inventory management
- Adhoc reports
- Real-time updates via Pusher
- CSRF protection
- Input sanitization

## Security

- Prepared statements for SQL injection prevention
- XSS protection via htmlspecialchars
- CSRF tokens
- Password hashing

## Real-time

Uses Pusher for WebSockets to update clients on sales, product additions, stock changes.