# EMS Pro — Employee Management System
### PHP + MySQL | Designed for XAMPP

---

## 📁 Project Structure

```
ems/
├── index.php               ← Login page (Admin + Employee)
├── database.sql            ← Import this to create DB & sample data
├── .htaccess               ← Security & PHP config
├── includes/
│   └── config.php          ← DB credentials & helper functions
├── admin/
│   ├── header.php          ← Admin layout header (sidebar + topbar)
│   ├── footer.php          ← Admin layout footer
│   ├── dashboard.php       ← Admin dashboard with stats
│   ├── employees.php       ← Manage employees (add/delete/toggle)
│   ├── departments.php     ← Manage departments
│   ├── leaves.php          ← Approve/reject leave requests
│   ├── attendance.php      ← Mark & view attendance
│   ├── payroll.php         ← Generate & manage payroll
│   ├── notices.php         ← Post company notices
│   └── logout.php
└── employee/
    ├── header.php          ← Employee layout header
    ├── footer.php          ← Employee layout footer
    ├── dashboard.php       ← Employee home with summary
    ├── profile.php         ← View & edit profile, change password
    ├── attendance.php      ← View own attendance by month
    ├── leaves.php          ← Apply & track leave requests
    ├── payslips.php        ← View payslips & salary history
    ├── notices.php         ← Read company notices
    └── logout.php
```

---

## 🚀 Installation on XAMPP (Step-by-Step)

### Step 1 — Copy Project Files
Copy the entire `ems` folder into:
```
C:\xampp\htdocs\ems\
```

### Step 2 — Start XAMPP Services
Open XAMPP Control Panel and start:
- ✅ **Apache**
- ✅ **MySQL**

### Step 3 — Import Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** on the left sidebar
3. Name the database: `ems_db` → Click **Create**
4. Click the `ems_db` database → go to **Import** tab
5. Click **Choose File** → select `ems/database.sql`
6. Click **Go** to import

### Step 4 — Configure Database (if needed)
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // Leave empty for default XAMPP
define('DB_NAME', 'ems_db');
define('BASE_URL', 'http://localhost/ems/');
```

### Step 5 — Open in Browser
Go to: **http://localhost/ems/**

---

## 🔑 Default Login Credentials

| Role     | Email             | Password   |
|----------|-------------------|------------|
| Admin    | admin@ems.com     | password   |
| Employee | alice@ems.com     | password   |
| Employee | bob@ems.com       | password   |
| Employee | carol@ems.com     | password   |

> ⚠️ Change passwords after first login for security.

---

## ✨ Features

### Admin Panel
| Feature          | Description                                      |
|------------------|--------------------------------------------------|
| Dashboard        | Stats: employees, departments, leaves, attendance |
| Employees        | Add, delete, toggle status, filter & search       |
| Departments      | Create and manage departments                     |
| Leave Requests   | Approve or reject with notes, pending badge count |
| Attendance       | Mark daily attendance per employee                |
| Payroll          | Generate monthly payroll, mark as paid            |
| Notices          | Post & delete company-wide announcements          |

### Employee Panel
| Feature     | Description                                        |
|-------------|----------------------------------------------------|
| Dashboard   | Welcome banner, today's status, recent data        |
| Profile     | View info, edit phone/address, change password     |
| Attendance  | View monthly attendance with check-in/out times    |
| Leaves      | Apply for leave, cancel pending, track all         |
| Payslips    | View salary history by month                       |
| Notices     | Read all company notices                           |

---

## 🛠️ Tech Stack
- **Backend:** PHP 8+ (PDO-ready, uses MySQLi)
- **Database:** MySQL 5.7+ / MariaDB (via XAMPP)
- **Frontend:** Vanilla HTML/CSS/JS — no frameworks needed
- **Fonts:** Google Fonts (Syne + DM Sans)
- **Icons:** Font Awesome 6.5

---

## 🔒 Security Notes
- Passwords hashed with `password_hash()` (bcrypt)
- All inputs sanitized with `htmlspecialchars` + `strip_tags`
- Prepared statements used for all DB queries
- Session-based authentication for admin & employee
- `.htaccess` blocks directory listing and protects config/SQL files

---

## 📞 Troubleshooting

**"Database connection failed"**
→ Make sure MySQL is running in XAMPP and `ems_db` database exists.

**"Page not found"**
→ Make sure the folder is named exactly `ems` in `htdocs`.

**Blank page or PHP errors**
→ Enable error display temporarily in `config.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

**Can't log in**
→ Re-import `database.sql` to restore default admin/employees.

---

*Built with ❤️ for XAMPP — EMS Pro v1.0*
