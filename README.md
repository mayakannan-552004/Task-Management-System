# 🏢 Enterprise Employee Task & Management System

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat-square&logo=php)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql)](https://www.mysql.com/)
[![XAMPP](https://img.shields.io/badge/XAMPP-v8.x-FB7A24?style=flat-square&logo=xampp)](https://www.apachefriends.org/)
[![UI Design](https://img.shields.io/badge/UI-Glassmorphism%20%26%20Dark%20Theme-00c4cc?style=flat-square)](#)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](#)

A complete, professional-grade **Employee Task & Management System** designed for modern workplaces, suitable for final-year college projects or business portfolios. 

Built using a secure, standard **PHP (PDO)** backend, **MySQL** database, and a highly responsive, interactive **HTML5/CSS3/JS Glassmorphism Dark Theme** frontend.

---

## 📸 Application Screenshot Showcase

Here is a look at the modern, responsive interface of the system:

| 🖥️ Admin Dashboard Overview | 🔑 Secure Glassmorphism Login |
|:---:|:---:|
| ![Admin Dashboard Overview](./Admin%20Dashboard.jpeg) | ![Login Page](./Login%20page.jpeg) |

| 📊 Employee Registration | 👤 Employee Dashboard Overview |
|:---:|:---:|
| ![Registration Page](./Register%20page.jpeg) | ![Employee Dashboard](./Employee%20Dashboard.jpeg) |

---

## 🚀 Key Features

### 🔐 Dual-Role Authentication & Security
*   **Secure Session Handling**: Role-based access control (RBAC) ensuring users only see what they are authorized to view.
*   **Password Hashing**: Uses PHP's `password_hash()` (bcrypt) for robust user password security.
*   **Quick Registration**: Employees can register directly from the portal and assign themselves to their respective departments.

### 📊 Admin Panel (Control Center)
*   **Interactive Dashboard**: Real-time counter metrics for Total Employees, Open/Completed Tasks, Leave Requests, and Attendance summaries.
*   **Employee Management**: Add, view, edit details, adjust departments, and manage employee accounts.
*   **Advanced Task Manager**: Assign tasks to specific employees, set priority levels (High, Medium, Low), specify deadlines, and track completion progress.
*   **Attendance & Leaves**: Approve/Reject attendance adjustments and official leave requests.
*   **Payroll & Salary Slip Generator**: Automatically calculate net salary based on base pay, bonuses, and deductions. Export payroll records instantly.
*   **Report Generation**: Export reports and employee performance metrics to CSV format.

### 💼 Employee Portal
*   **Personalized Dashboard**: Track assigned tasks, completion status, and personal attendance statistics.
*   **Task Updates**: Update task progress status (Pending, In Progress, Completed) dynamically.
*   **Leave Requests**: Apply for leave (Casual, Medical, Earned) and view approval status.
*   **Attendance Requests**: Request manual attendance correction or check-in verification.
*   **Payroll History**: View monthly salary receipts, bonuses, and deductions history.

---

## 🛠️ Tech Stack & Requirements

*   **Frontend**: HTML5, CSS3 (Glassmorphism layout, modern responsive Flex/Grid), Vanilla JavaScript (No heavy frameworks for speed and reliability), `particles.js` for dynamic login UI.
*   **Backend**: PHP 7.4+ (Written in procedural-styled files with structured logic, utilizing **PDO** for safe database communication).
*   **Database**: MySQL 5.7+ / MariaDB (Equipped with foreign keys, cascading deletion, and proper schema design).
*   **Environment**: XAMPP, WAMP, or any Apache/PHP/MySQL server environment.

---

## ⚙️ Installation & Setup (Step-by-Step)

Follow these simple steps to run the project locally on your machine:

### Step 1: Clone or Copy Project Files
Copy/Clone the project folder and paste it inside your web server's root directory:
*   For XAMPP on Windows: `C:\xampp\htdocs\employee`
*   For Linux: `/var/www/html/employee`

### Step 2: Start XAMPP Server
1. Open the **XAMPP Control Panel**.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.
4. Confirm both services show a green status.

### Step 3: Create & Import Database
1. Open your browser and navigate to **[http://localhost/phpmyadmin](http://localhost/phpmyadmin)**.
2. Create a new database named **`employee_management`** with collation `utf8mb4_general_ci`.
3. Select the `employee_management` database in the left panel.
4. Click the **Import** tab on the top menu.
5. Click **Choose File** and select **`database.sql`** from the root folder of the project, then click **Go**.
6. **(Required)** Repeat the import process using the **`database_additions.sql`** file to populate features like Leave Requests, Attendance Logs, and extra departments.

### Step 4: Configure Database Connection (Optional)
If you have set a custom password for your MySQL `root` user, edit the database configurations file:
*   File Location: [`config/database.php`](file:///c:/xampp/htdocs/employee/config/database.php)
*   Update `$db_pass = 'your_custom_password';`

### Step 5: Verify the Setup
The system includes an automated diagnostics script to check database status and configuration:
*   Go to **[http://localhost/employee/check.php](http://localhost/employee/check.php)**
*   If you see **"ALL CHECKS PASSED"**, your application is ready to run!

---

## 🔐 Default Credentials

To get started immediately, use the default credentials below:

### 1. System Administrator (Admin)
*   **Email**: `admin@company.com`
*   **Password**: `password`
*   *(Optional)* To change the admin password to a secure `Admin@123`, visit **`http://localhost/employee/setup_admin.php`** once, then delete that setup file for security.

### 2. Standard Employee
*   Click **Register** on the main login screen to create a new employee profile, select a department, and sign in.

---

## 📂 Project Directory Structure

```text
c:/xampp/htdocs/employee/
├── config/                  # Configuration & database connection files
│   ├── database.php         # PDO connection script
│   └── auth.php             # Session management & user roles validator
├── admin/                   # Administrator dashboard and sub-features
│   ├── index.php            # Admin Dashboard (KPI metrics & charts)
│   ├── employees.php        # Manage users & employee roster
│   ├── tasks.php            # Assign & audit employee tasks
│   ├── attendance.php       # Attendance logs & review requests
│   ├── payroll.php          # Payroll calculator & CSV exports
│   └── reports.php          # Department performance reports
├── employee/                # Employee dashboard and sub-features
│   ├── index.php            # Employee landing panel
│   ├── tasks.php            # Assigned task updates
│   ├── leaves.php           # Apply for leaves & check status
│   └── payroll.php          # Personal salary statements
├── assets/                  # CSS styles, JS files, and icon packages
│   ├── css/                 # Glassmorphic Dark UI stylesheets
│   └── js/                  # Interactive table filters, particles configurations
├── uploads/                 # Storage for employee profile photos
├── database.sql             # Primary SQL installation file
├── database_additions.sql   # Extended SQL modules file
└── README.md                # Project documentation
```

---

## 📝 License

This project is open-source and available under the **MIT License**. Feel free to customize and expand it for your academic assignments or business operations!
