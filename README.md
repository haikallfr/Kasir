# POS Admin Starter (PHP + MySQL + Tailwind)

A minimal starter to manage **menu items**, **prices**, **tax/service toggles**, and **menu photos** via a simple PHP admin backed by MySQL, styled with Tailwind.

## Features
- Admin pages to **list**, **create**, and **edit** menu items
- Per-item toggles: **apply tax** (default 3%) & **apply service** (default 4%)
- Per-item price mode: **INCLUSIVE** or **EXCLUSIVE** (overrides global default)
- Upload **primary image** for an item (stored in `/public/uploads`)
- **Global settings** for tax %, service %, default price mode, rounding
- Categories
- PDO + prepared statements; simple CSRF token

## Requirements
- PHP 8.0+
- MySQL/MariaDB
- Web server pointing to `/public` (or use PHP built-in server)

## Setup
1. Create a database (e.g., `pos`).
2. Import SQL:
   ```sh
   mysql -u your_user -p your_database < migrations/schema.sql
   ``` 
3. Copy `config.example.php` to `config.php` and edit DB credentials.
4. Run locally:
   ```bash
   php -S localhost:8080 -t public
   ```
5. Open:
   - Admin Menu List: `http://localhost:8080/admin/menu.php`
   - Admin Settings:  `http://localhost:8080/admin/settings.php`

## Notes
- Images are stored under `public/uploads/`. Ensure the folder is writable.
- This is a **starter**; add auth, roles, audit logs, etc., as needed.
