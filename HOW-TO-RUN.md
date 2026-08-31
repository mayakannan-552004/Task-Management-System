# How to Run – Step by Step

Follow these steps in order.

---

## Step 1: Start XAMPP

1. Open **XAMPP Control Panel**.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.
4. Wait until both show **Running** (green).

---

## Step 2: Create the Database

1. Open your browser and go to: **http://localhost/phpmyadmin**
2. Click the **Import** tab.
3. Click **Choose File** and select:  
   `C:\xampp\htdocs\employee\database.sql`
4. Scroll down and click **Go**.
5. Wait for the message **Import has been successfully finished**.
6. In the left sidebar you should see database **employee_management** and its tables.

---

## Step 2b: Import Additional SQL (Important – do this in phpMyAdmin)

**You must import the additional SQL file** so Leave Requests, Attendance Requests and extra departments work.

1. In phpMyAdmin, click **employee_management** in the left sidebar (select the database).
2. Click the **Import** tab at the top.
3. Click **Choose File** and select:  
   `C:\xampp\htdocs\employee\database_additions.sql`
4. Scroll down and click **Go**.
5. Wait for **Import has been successfully finished**.

This adds:
- **leave_requests** table (employee leave apply → admin approve)
- **attendance_requests** table (employee attendance request → admin mark)
- **10 extra departments** (e.g. IT, Sales, Customer Support, etc.)

**If you did a fresh install:** Run **database.sql** first (Step 2), then run **database_additions.sql** (Step 2b).  
**If you already had the app:** Run only **database_additions.sql** (Step 2b) once.

---

## Step 3: Check Database Login (Optional)

- Default MySQL in XAMPP: user **root**, password **blank**.
- If you set a MySQL password, edit:  
  `C:\xampp\htdocs\employee\config\database.php`  
  and set `$db_pass = 'your_password';`

---

## Step 3.5: Verify Setup (Recommended)

1. In the browser go to: **http://localhost/employee/check.php**  
   (Or **http://localhost:8080/employee/check.php** if you use port 8080.)
2. You should see **ALL CHECKS PASSED** and **OK** for Database, Config, Tables.
3. If any **FAIL** appears, fix that first (e.g. import database, enable PHP extensions).

---

## Step 4: Open the Application

1. In the browser go to: **http://localhost/employee/**  
   (Or **http://localhost:8080/employee/** if you use port 8080.)
2. You will be redirected to the **Login** page.

---

## Step 5: Login as Admin

1. Use:
   - **Email:** `admin@company.com`
   - **Password:** `password`
2. Click **Sign In**.
3. You will see the **Admin Dashboard** (sidebar: Dashboard, Employees, Tasks, Attendance, Payroll, Reports).

---

## Step 6: (Optional) Set Admin Password to Admin@123

1. In the browser go to: **http://localhost/employee/setup_admin.php**
2. You should see: *Admin password updated. Login: admin@company.com / Admin@123*
3. From now on use password **Admin@123** for admin login.
4. For security, you can delete the file:  
   `C:\xampp\htdocs\employee\setup_admin.php`

---

## Step 7: Register an Employee (Optional)

1. Logout (sidebar → **Logout**).
2. On the login page click **Register**.
3. Fill: Full Name, Email, Password (min 6 chars), Department.
4. Click **Register**.
5. Login with that email and password — you will see the **Employee Dashboard** (My Tasks, Attendance, Payroll).

---

## Step 8: Use the System

- **As Admin:**  
  Dashboard, Employees, Tasks, Attendance, Payroll, Reports.  
  Add/Edit/Delete, filters, export CSV where available.
- **As Employee:**  
  Dashboard, My Tasks (update status), Attendance summary, Payroll history.

---

## Quick Reference

| Step | Action | URL / Info |
|------|--------|------------|
| 1 | Start Apache & MySQL | XAMPP Control Panel |
| 2 | Import database | http://localhost/phpmyadmin → Import → database.sql |
| 3 | (If needed) Set MySQL password | config/database.php |
| 4 | Open app | http://localhost/employee/ |
| 5 | Admin login | admin@company.com / password |
| 6 | (Optional) New admin password | http://localhost/employee/setup_admin.php |
| 7 | (Optional) Register employee | Login page → Register |

---

## If Something Fails

- **"require_once ... config/config.php Failed" or "Invalid response" when saving**  
  The project must run from the **employee** folder (e.g. `C:\xampp\htdocs\employee`).  
  Open **http://localhost/employee/** (not http://localhost/). Then try Save again.

- **"Database connection failed"**  
  MySQL not running, or wrong user/password in `config/database.php`.  
  Create database `employee_management` and import `database.sql` again.

- **Blank or error page**  
  Apache not running, or PHP errors.  
  Check XAMPP Apache logs: `C:\xampp\apache\logs\error.log`

- **404 / Page not found**  
  Use: **http://localhost/employee/** or **http://localhost:8080/employee/**  
  (Project folder must be `employee` inside `C:\xampp\htdocs`).  
  The app auto-detects the base URL, so it works on any port.

- **Login does nothing**  
  Clear browser cache/cookies for localhost and try again, or use a different browser.
