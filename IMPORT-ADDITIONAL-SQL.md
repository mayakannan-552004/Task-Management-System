# phpMyAdmin la Additional SQL Import Pannalam

## Step-by-step (Tamil / English)

### 1. phpMyAdmin open pannunga
- Browser la type pannunga: **http://localhost/phpmyadmin**
- Enter press pannunga.

### 2. Database select pannunga
- Left side la **employee_management** nu irukku — adha **click** pannunga.
- Illa na first **database.sql** import pannunga (Step 3 la irukku).

### 3. Import tab open pannunga
- Top la **Import** nu oru tab irukku — adha **click** pannunga.

### 4. File choose pannunga
- **Choose File** (or) **Browse** button click pannunga.
- Folder open aagum: **C:\xampp\htdocs\employee** ku poonga.
- **database_additions.sql** file ah select pannunga.
- **Open** click pannunga.

### 5. Import start pannunga
- Page ah scroll panni **Go** button ah click pannunga.
- "Import has been successfully finished" nu message varum.

### 6. Check pannunga
- Left side la **employee_management** expand pannunga.
- **leave_requests** and **attendance_requests** tables kaanum.
- **departments** table la 10 extra rows add aagirum.

---

## Summary (English)

| Step | Action |
|------|--------|
| 1 | Open http://localhost/phpmyadmin |
| 2 | Click database **employee_management** (left sidebar) |
| 3 | Click **Import** tab (top) |
| 4 | Choose File → select **C:\xampp\htdocs\employee\database_additions.sql** |
| 5 | Click **Go** |
| 6 | Wait for "Import has been successfully finished" |

Ippo app la Leave Apply, Attendance Request, and extra departments ellam work aagum.
