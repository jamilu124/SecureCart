# SecureCart
### A Secure and Practical E-Commerce Web Application

SecureCart is a PHP and MySQL-based e-commerce web application designed to provide a practical online shopping experience while placing strong emphasis on application security, data protection, and reliable transaction handling.

The project was developed as an opportunity to apply web development and information security concepts to a real-world application. Rather than focusing only on the shopping interface, SecureCart also addresses important aspects of backend development, authentication, access control, database management, and inventory operations.

**The idea is simple: an online store should not only be easy to use; it should also be designed with security and reliability in mind.**

---

## Project Overview

SecureCart provides separate experiences for customers and administrators.

Customers can browse available products, manage their shopping carts, place orders, select payment methods, and track their order history.

Administrators can manage products, monitor orders, and handle payment verification through a dedicated dashboard.

### Key Features

**Customer Features**
- Customer registration and login.
- Product browsing and shopping.
- Shopping cart management.
- Checkout and order placement.
- Bank transfer and Cash on Delivery (COD) payment options.
- Customer order history.
- Order status tracking.

**Administrator Features**
- Dedicated administrator dashboard.
- Product creation, editing, and deletion.
- Product image uploads.
- Order management.
- Payment verification.
- Inventory monitoring.

**Security Features**
- Password hashing using Argon2id.
- Role-based access control for customer and administrator accounts.
- CSRF protection.
- PDO prepared statements for database operations.
- Login rate limiting.
- Secure session configuration.
- Validation and controlled handling of product image uploads.
- Transaction-based checkout operations.
- Activity logging.
- Inventory movement tracking.

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8 | Backend application logic |
| MySQL | Relational database |
| HTML5 | Page structure |
| CSS3 | User interface styling |
| JavaScript | Client-side interactions |
| PDO | Secure database connectivity |
| Apache | Local web server |
| XAMPP | Local development environment |
| Git & GitHub | Version control and source code management |

---

## Application Structure

The project follows a structured organization to separate application responsibilities.

```text
SecureCart/
│
├── app/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Models/
│   ├── Services/
│   └── Views/
│       ├── admin/
│       ├── auth/
│       └── customer/
│
├── config/
│   ├── app.php
│   ├── bootstrap.php
│   ├── database.php
│   ├── env.php
│   ├── security.php
│   └── session.php
│
├── database/
│   └── migrations/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   └── js/
│   ├── .htaccess
│   └── index.php
│
├── .gitignore
└── .htaccess
```

This structure helps keep controllers, database models, business logic, configuration, and presentation files organized.

---

## Getting Started

Follow these steps to run SecureCart locally.

### Prerequisites

Install the following:

- XAMPP with Apache, MySQL, and PHP 8 or later.
- Git.
- A web browser.
- Visual Studio Code or another code editor.

### 1. Clone the Repository

Open your terminal and run:

```bash
git clone https://github.com/jamilu124/SecureCart.git
```

Move into the project directory:

```bash
cd SecureCart
```

### 2. Set Up the Database

1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin.
3. Create a MySQL database named `securecart_db`.
4. Import the SQL migration files from `database/migrations/` in numerical order, starting with `001`.

### 3. Configure Environment Variables

Create a local `.env` file using `.env.example` as your starting template.

Configure your database connection details and other required environment values according to the application's configuration.

**Important:** Never upload your actual `.env` file, database passwords, or secret application keys to GitHub.

### 4. Run the Application

For a standard XAMPP installation, place the project inside:

```text
C:\xampp\htdocs\securecart
```

Start Apache and MySQL, then open:

```text
http://localhost/securecart/public
```

---

## Security and Development Approach

Security was considered throughout the development process rather than treated as an additional feature.

Some of the key implementation decisions include:

- Passwords are stored using secure password hashing.
- Database queries use PDO prepared statements.
- Authentication and authorization are handled separately.
- Administrative routes are protected by role-based access control.
- Forms use CSRF protection.
- Login attempts are subject to rate limiting.
- Checkout operations use database transactions to help maintain data consistency.

These measures demonstrate the importance of building applications that consider both functionality and security.

---

## Project Screenshots

Screenshots will be added here to demonstrate the application's interface and functionality.

| Customer Storefront | Shopping Cart |
|---|---|
![SecureCart Storefront](screenshots/storefront.png) | ![SecureCart Shopping Cart](screenshots/shopping-cart.png) |

| Checkout | Administrator Dashboard |
|---|---|
| ![SecureCart Checkout](screenshots/checkout.png) | ![SecureCart Admin Dashboard](screenshots/admin-dashboard.png) |

---

## Current Project Status

**Development status:** Ongoing

SecureCart has reached a functional stage, with its main customer shopping workflow, administrator functionality, and security mechanisms implemented.

Further testing, interface improvements, documentation, and deployment preparation can continue as the project develops.

---

## Future Improvements

Some areas that could be explored in future versions include:

- Online payment gateway integration.
- Email notifications for order updates.
- More comprehensive automated testing.
- Improved analytics and reporting.
- Deployment to a production hosting environment.
- AI-assisted product discovery and customer support, where these features provide genuine value.

These are potential improvements, not features currently claimed as implemented.

---

## Why SecureCart?

Modern e-commerce development requires more than creating pages where customers can purchase products. It requires an understanding of how data is stored, how users are authenticated, how transactions are processed, and how applications can be protected against common security risks.

SecureCart represents my effort to bring these concepts together in one practical project.

As technology continues to evolve, especially with the rapid growth of Artificial Intelligence, I believe strong software engineering fundamentals remain essential. AI can help developers build faster, but understanding the systems being built is what makes the difference.

**My goal is not simply to build applications that work, but to understand how to build applications that people can trust.**

---

## Author

**Jamilu Ishiyaku Abdulrahman**

Informatics and Computer Engineering Education  
Universitas Negeri Semarang (UNNES), Indonesia

- GitHub: [@jamilu124](https://github.com/jamilu124)
- LinkedIn: [Jamilu Ishiyaku Abdulrahman](https://www.linkedin.com/in/jamilu-ishiyaku-abdulrahman-134abb353/)

---

*Built with PHP, MySQL, and a focus on secure application development.*
