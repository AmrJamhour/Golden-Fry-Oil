# Golden Fry Oil – E-Commerce Web Platform

[![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

Full-stack e-commerce platform for cooking oil products featuring secure authentication, dynamic product management, real-time cart operations, order processing with invoice generation, and a comprehensive admin dashboard.

## 📋 Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [System Architecture](#system-architecture)
- [Installation](#installation)
- [Usage](#usage)
- [Screenshots](#screenshots)
- [Database Schema](#database-schema)
- [Contributors](#contributors)

## ✨ Features

### Customer-Facing Features
- **User Authentication**: Secure registration and login system with session management
- **Product Catalog**: Dynamic display of cooking oil products with detailed information
- **Shopping Cart**: Real-time cart management (add, remove, update quantities)
- **Order Processing**: Seamless checkout flow with order confirmation
- **Digital Invoices**: Automated invoice generation for completed orders
- **Contact System**: Customer inquiry form with email notifications

### Admin Dashboard
- **Product Management**: Full CRUD operations for product inventory
- **Order Lifecycle Tracking**: View, edit, and update order statuses
- **User Administration**: Manage customer accounts and access levels
- **Invoice Generation**: Create and print invoices for orders
- **System Settings**: Configure appearance, SEO, email templates, integrations, and backups
- **Analytics Dashboard**: Track sales, revenue, and user activity

## 🛠️ Tech Stack

**Frontend:**
- HTML5, CSS3
- JavaScript (ES6+)
- Responsive design (mobile-first approach)

**Backend:**
- PHP 7.4+
- MySQL 8.0+
- Session-based authentication

**Development Tools:**
- XAMPP (Apache + MySQL + PHP)
- PhpStorm IDE
- Draw.io (UML diagrams)

## 🏗️ System Architecture

```
golden-fry-oil/
├── admin/              # Admin dashboard pages
│   ├── dashboard.php
│   ├── products.php
│   ├── orders.php
│   ├── users.php
│   └── settings.php
├── assets/             # Static resources
│   ├── css/
│   ├── js/
│   └── images/
├── config/             # Configuration files
│   └── database.php
├── includes/           # Reusable components
│   ├── header.php
│   ├── footer.php
│   └── auth.php
├── pages/              # Customer-facing pages
│   ├── home.php
│   ├── about.php
│   ├── menu.php
│   ├── collection.php
│   └── contact.php
├── db/                 # Database schema
│   └── schema.sql
└── index.php           # Entry point
```

## 🚀 Installation

### Prerequisites
- XAMPP (or similar LAMP/WAMP stack)
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Web browser (Chrome, Firefox, Safari)

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/AmrJamhour/golden-fry-oil.git
   cd golden-fry-oil
   ```

2. **Start XAMPP**
   - Start Apache and MySQL services

3. **Create database**
   ```bash
   # Access phpMyAdmin at http://localhost/phpmyadmin
   # Create a new database named 'golden_fry_oil'
   # Import db/schema.sql
   ```

4. **Configure database connection**
   ```php
   // config/database.php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'golden_fry_oil');
   ```

5. **Access the application**
   ```
   Customer site: http://localhost/golden-fry-oil/
   Admin panel:   http://localhost/golden-fry-oil/admin/
   ```

### Default Admin Credentials
```
Username: admin
Password: admin123
```
**⚠️ Change these credentials immediately after first login**

## 📖 Usage

### Customer Workflow
1. Browse products on the home page or collection page
2. Add items to cart
3. Register/login to proceed to checkout
4. Complete payment information
5. Receive order confirmation and digital invoice

### Admin Workflow
1. Login to admin dashboard
2. Manage products (add, edit, delete)
3. Track and update order statuses
4. Generate invoices for orders
5. Configure system settings
6. Monitor sales analytics

## 📸 Screenshots

### Customer Interface
![Homepage](screenshots/homepage.png)
*Clean, golden-themed homepage with call-to-action buttons*

![Product Collection](screenshots/collection.png)
*Grid-based product catalog with "Add to Cart" functionality*

![Shopping Cart](screenshots/cart.png)
*Real-time cart management interface*

### Admin Dashboard
![Admin Panel](screenshots/admin-dashboard.png)
*Comprehensive dashboard with analytics and quick actions*

![Product Management](screenshots/product-management.png)
*CRUD interface for inventory management*

![Order Tracking](screenshots/orders.png)
*Order lifecycle management with status updates*

## 🗄️ Database Schema

### Key Tables
- **users**: Customer and admin account information
- **products**: Product catalog with pricing and inventory
- **orders**: Order records with customer and product details
- **order_items**: Line items for each order
- **cart**: Shopping cart session data
- **settings**: System configuration parameters

### ER Diagram
![ER Diagram](screenshots/uml-diagram.png)

## 👥 Contributors

- **Amr Sami Salah Jamhour** - Full-stack development (50%)
- **Ihab Ghassan Ayash Habash** - Full-stack development (50%)

**Academic Project** – Web Programming Course, An-Najah National University (2024-2025)

## 📝 License

This project was developed as an academic assignment for educational purposes.

## 🔗 Links

- **Live Demo**: [Coming Soon]
- **Documentation**: [Project Report](docs/Golden_Fry_Oil_Report.pdf)
- **LinkedIn**: [Amr Jamhour](https://linkedin.com/in/amr-jamhour-09aa75351)

---

**Developed with** ☕ **by Computer Engineering students at An-Najah National University**
