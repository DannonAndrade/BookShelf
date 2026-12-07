BookShelf
A PHP/MySQL web app for tracking books, reading progress, reviews and reading goals.
Setup
1. Install XAMPP with PHP 8.1+ and start Apache and MySQL. Enable pdo_mysql, openssl and allow_url_fopen if disabled.
2. Back up any existing bookshelf database. On a fresh database installation, import database/bookshelf.sql through phpMyAdmin.
3. Replace the password placeholder in database/privileges.sql with a strong password and run the SQL as a database administrator.
4. Copy the contents of app/ (including .htaccess) into XAMPP's htdocs/bookshelf/ folder.
5. Copy config.example.php to config.local.php and set the database password from step 3. Adjust the host and port if needed. Do not commit this file.
6. Open http://localhost/bookshelf/ and register an account (password must be at least 8 characters).
Open Library search requires an internet connection. To test multiple users, register separate accounts in two browsers using the same application and database.