# 🪪 VISITOR MANAGEMENT SYSTEM

A production-ready visitor management system built with PHP and MySQL — registration & self check-in, QR scan in/out, blacklist, printable badges, email alerts, and a bilingual admin console.

---

## ✨ Features

- 📊 **Dashboard**: Stats for total visitors, currently inside, today’s visits, and pending approvals — plus recent check-ins.
- 👥 **Visitor Management**: Add, approve, reject, and delete visitors; searchable DataTables list and full visitor detail.
- 🚪 **Self Check-in**: Visitors scan the entrance QR (no login) to open the check-in form and complete registration on site.
- 📷 **QR Scan In / Out**: Staff camera scanner (`scan.php`) checks visitors in or out via unique QR tokens.
- 🎫 **Visitor Badge**: Printable badge with QR, photo, company, date, and status (staff login or visitor token link).
- 🚫 **Blacklist**: Add / remove blocked ID numbers; registration and check-in are rejected server-side on match.
- 📜 **Activity Log**: Audit trail for login, visitor actions, and blacklist changes — filter by user, date, and action.
- 📧 **Email Notifications**: Registration confirmation, approval (with QR link), and rejection (with reason).
- 👤 **User Management**: Admins can create and edit Security / Staff accounts.
- 🛡️ **Role-Based Access**: Admin, Security, and Staff with distinct menus and permissions.
- 🌐 **Multilingual**: English and 中文 with one-click language switch.
- 🎨 **Themes**: Light / dark mode persisted in `localStorage`.
- 🔐 **Security**: PDO prepared statements, CSRF tokens, session timeout, XSS escaping, and `.htaccess` path protection.

---

## 🏗️ Tech Stack

| Category | Technology |
| --- | --- |
| 🖥️ Frontend | PHP templates, Bootstrap 5, custom CSS, vanilla JS, DataTables, html5-qrcode |
| 🔙 Backend | PHP (Apache / XAMPP / cPanel) |
| 🗄️ Database | MySQL / MariaDB |
| 🔐 Authentication | PHP sessions, `password_hash` (bcrypt), CSRF token |
| 📤 Storage | Local `uploads/` directory |
| 🔗 Architecture | Server-rendered pages + JSON scan API (`scan_process.php`) |
| 🛠️ Local Dev | XAMPP (Apache + MySQL + phpMyAdmin) |

---

## 🚀 Quick Start

### 1. Requirements

- PHP 7.4+ (8.x recommended, PDO MySQL enabled)
- MySQL 5.7+ / MariaDB
- Apache with `mod_rewrite` (optional, for `.htaccess` path protection)

### 2. Install

1. Place the project under your web root, e.g. `C:\xampp\htdocs\visitor`
2. Create / import the database:

   ```bash
   # Local XAMPP
   mysql -u root < database.sql
   ```

   If `qr_token` / `photo` columns are missing, also import `database_qr_upgrade.sql` (or `add_qr_token_column.sql`).

   On cPanel / shared hosting, select your database in phpMyAdmin and import `database.sql`.

3. Edit credentials in `config/database.php` if needed:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'vms_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. Edit `config/app.php`: set `APP_URL` (e.g. `http://localhost/visitor`) and optionally timezone / session lifetime.

5. Set the admin password (recommended once after import):

   ```bash
   php setup/set_admin_password.php
   ```

   Then restrict or remove web access to `setup/`.

6. Ensure `uploads/` is writable by the web server.

7. Open `http://localhost/visitor` and sign in.

### 3. Default Accounts

| Username | Role | Password |
| --- | --- | --- |
| `admin` | Admin | `Admin@123` |
| `security1` | Security | `password` |
| `staff1` | Staff | `password` |

> After first login, change these passwords in production. `admin` is set to `Admin@123` by `setup/set_admin_password.php`.

---

## 🎬 Project Walkthrough

Click the preview image below to watch the full system walkthrough on Google Drive:

<a href="YOUR_DRIVE_VIDEO_LINK" target="_blank">
  <img width="100%" alt="Dashboard View" src="docs/screenshots/dashboard.png" />
</a>

> Replace `YOUR_DRIVE_VIDEO_LINK` with your Google Drive (or YouTube) URL, and drop the preview image at `docs/screenshots/dashboard.png`.

---

## 📁 Project Structure

```text
visitor/
├── index.php                  # Redirects to login (or dashboard if signed in)
├── login.php / logout.php     # Authentication
├── register.php               # Public visitor registration
├── checkin.php                # Entrance-QR gated self check-in
├── scan.php                   # Staff camera scanner
├── scan_process.php           # Check-in / check-out API
├── badge.php                  # Printable visitor badge
├── config/
│   ├── app.php                # App URL, languages, session, entrance token
│   └── database.php           # MySQL credentials & PDO helper
├── includes/                  # PHP core libraries
│   ├── init.php               # Bootstrap (config, session, language)
│   ├── Auth.php               # Login, sessions, RBAC
│   ├── Database.php           # PDO singleton
│   ├── Session.php            # Session timeout & CSRF
│   ├── Language.php           # i18n loader
│   ├── MailService.php        # Registration / approval / rejection email
│   ├── LogService.php         # Activity log writer
│   ├── QRHelper.php           # QR token & image URL
│   ├── helpers.php            # e(), redirect()
│   ├── layout_admin.php / layout_footer.php
├── admin/
│   ├── index.php              # Dashboard & stats
│   ├── visitors.php           # Visitor list & actions
│   ├── visitor_detail.php     # Single visitor profile
│   ├── entrance_qr.php        # Printable entrance QR
│   ├── blacklist.php          # Blacklist CRUD
│   ├── activity_log.php       # Audit log
│   ├── users.php              # User management (Admin)
│   ├── settings.php           # Read-only app config
│   └── change_password.php    # Change own password
├── js/
│   ├── qr-scanner.js          # Staff scan camera
│   └── entrance-scanner.js    # Visitor entrance scan
├── assets/css/style.css       # UI + dark mode
├── lang/
│   ├── en.php / zh.php
├── uploads/                   # Stored files
├── setup/
│   └── set_admin_password.php
├── database.sql               # Full schema + seed
├── database_qr_upgrade.sql    # QR / photo columns
└── .htaccess                  # Block includes / config / lang / setup
```

---

## 🔐 Roles Overview

| Role | Capabilities |
| --- | --- |
| **Admin** | Full access — visitors, blacklist add/remove, activity log, users, settings, scan |
| **Security** | Visitors (approve / reject / delete), blacklist add (no remove), scan — no users / logs |
| **Staff** | Dashboard, visitor list, add visitor, scan — no approve / reject / delete, no blacklist |

---

## 🖼️ Project Screenshots


<table border="0">
  <tr>
    <td width="50%">
      <img width="100%" alt="Dashboard Scan View" src="https://github.com/user-attachments/assets/f4a3b47c-f329-4846-926d-8ed137526cdc" />
    </td>
    <td width="50%">
      <img width="100%" alt="Visitor Management View" src="https://github.com/user-attachments/assets/538ccf66-809c-4594-9618-76b93a573c4b" />
    </td>
  </tr>
  <tr>
    <td width="50%">
      <img width="100%" alt="Check-in / Scan View" src="docs/screenshots/checkin.png" />
    </td>
    <td width="50%">
      <img width="100%" alt="QR Code View" src="https://github.com/user-attachments/assets/670fef11-eef1-4a4c-9c2d-598474af9789" />
    </td>
  </tr>
</table>
