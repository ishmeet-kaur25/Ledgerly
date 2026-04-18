# Ledgerly - Smart Shop Management System

A fully functional web-based business management system built for small shop owners to replace traditional notebooks with a digital system.

## 🌐 Live Demo
[Coming Soon - Will be updated after deployment]

## 📋 Project Overview
Ledgerly helps small business owners manage their shop digitally. It handles inventory, billing, expenses, customer credit (Khata), staff, suppliers, reminders, GST bills, and more.

## 🎯 Target Users
Small business owners — handloom shops, grocery stores, clothing shops, electronics stores, etc.

## 🏗️ Technologies Used
- **HTML5** — Page structure
- **CSS3** — Styling, responsive design, animations
- **JavaScript** — Form validation, bill calculator, barcode generator, DOM manipulation
- **PHP** — Server-side logic, authentication, sessions, cookies, file upload
- **MySQL** — Database storage (10 tables)
- **Chart.js** — Reports and graphs
- **JsBarcode** — Barcode generation

## 📄 Pages
1. Splash Screen — Logo animation
2. Home Page — Landing page with features
3. Register / Login — User authentication
4. Dashboard — Business overview with stats
5. Inventory — Product management with image upload
6. Billing — Create bills with auto calculator
7. Expenses — Track business expenses
8. Digital Khata — Customer credit/debit tracking
9. Barcode Generator — Auto barcode for products
10. Staff Management — Employee tracking
11. Suppliers — Supplier directory
12. Reminders — Payment and restock reminders
13. Reports — Charts and business analytics
14. GST Bills — Bills with GST calculation
15. About — About the app
16. Contact — Contact form

## 🗄️ Database Tables
1. users
2. products
3. bills
4. bill_items
5. expenses
6. customers
7. khata_transactions
8. staff
9. suppliers
10. reminders
11. gst_bills
12. gst_bill_items

## ⚡ Key Features
- User registration and login with password hashing
- Remember Me cookie (30 days)
- Session management across all pages
- Product image file upload
- Auto bill calculator (JavaScript)
- GST calculation (5%, 12%, 18%, 28%)
- Barcode generator for all products
- Charts and graphs (Chart.js)
- Low stock alerts
- Overdue reminder alerts
- Search and filter on all pages
- Fully responsive design (mobile, tablet, desktop)
- Hamburger menu for mobile

## 🚀 How to Run Locally
1. Install XAMPP
2. Clone this repository into `C:/xampp/htdocs/ledgerly`
3. Start Apache and MySQL in XAMPP
4. Open phpMyAdmin and create database `ledgerly_db`
5. Import the `database.sql` file
6. Open browser and go to `http://localhost/ledgerly`

## 👩‍💻 Developer
**Ishmeet Kaur**
B.Tech Computer Science — Jain University, Bangalore
Course: Web Technologies (23CSE404)