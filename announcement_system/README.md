# PHP + MySQL Announcement Management System

## Features
- Admin login using username and password (passwords stored with `password_hash`).
- Admin dashboard with total, published and draft counts.
- Create, edit, delete, publish and unpublish announcements.
- Categorize announcements as General, Exam Cell or Notification.
- Optional scheduled publish date/time.
- Multiple file attachments per announcement. Common file types are accepted; server scripts/configuration files are blocked.
- Public user page shows only published announcements whose publish time has arrived.
- PDO prepared statements, output escaping, CSRF tokens and session ID regeneration.

## Requirements
- PHP 7.4+ (PHP 8.x recommended), PDO MySQL extension
- MySQL 5.7+ / MariaDB
- Apache or another PHP-capable web server

## Install with XAMPP
1. Copy the `announcement_system` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin at `http://localhost/phpmyadmin` and import `database.sql`.
4. Open `config.php` and set DB_HOST, DB_NAME, DB_USER and DB_PASS to your MySQL settings.
5. Open Command Prompt and run:

   `cd C:\xampp\htdocs\announcement_system`

   `C:\xampp\php\php.exe create_admin.php adminname "Use-A-Strong-Password"`

   Use a password of at least 10 characters. This creates the first admin account. Do not publish or expose this command/password.
6. Admin login: `http://localhost/announcement_system/login.php`
7. User announcements: `http://localhost/announcement_system/user/`

## Notes
- The public page does not require user login.
- Drafts and announcements scheduled for a future time are not shown publicly.
- Delete is permanent. A confirmation prompt is shown before deletion.
- Uploaded files are stored in `uploads/announcements` and downloaded through a PHP endpoint with attachment headers.
- Existing installations: import the updated `database.sql` to create the `announcement_files` table.
- Existing installations: add the category field with `ALTER TABLE announcements ADD category ENUM('general','exam_cell','notification') NOT NULL DEFAULT 'general'` before using the updated admin form.
- For uploads larger than 2 MB, update XAMPP's `php.ini` values `upload_max_filesize` and `post_max_size` to at least 25M. Restart Apache.
- For production, use HTTPS, a strong unique admin password, regular database backups, and restrict access to the admin URL where practical.
