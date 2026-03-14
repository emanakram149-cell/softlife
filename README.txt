============================================
  SoftLife – Personal Growth Tracker
  Setup Guide for XAMPP
============================================

STEP 1: PLACE THE FOLDER
--------------------------
Copy the entire "softlife" folder to:
  C:\xampp\htdocs\softlife

STEP 2: IMPORT THE DATABASE
-----------------------------
1. Open your browser and go to: http://localhost/phpmyadmin
2. Click "New" to create a new database named: softlife
   (or it will be created automatically on first import)
3. Select the "softlife" database
4. Click "Import" tab at the top
5. Click "Choose File" and select: softlife/database/softlife.sql
6. Click "Go" to import

STEP 3: CONFIGURE DATABASE (if needed)
----------------------------------------
Open: softlife/config/db.php

Default XAMPP settings (usually no change needed):
  DB_HOST: localhost
  DB_USER: root
  DB_PASS: (empty)
  DB_NAME: softlife

If your XAMPP uses a password, update DB_PASS.

STEP 4: START XAMPP
---------------------
1. Open XAMPP Control Panel
2. Start Apache
3. Start MySQL

STEP 5: OPEN THE APP
---------------------
Go to: http://localhost/softlife

============================================
  FILE STRUCTURE
============================================

softlife/
├── index.php           ← Login Page
├── signup.php          ← Signup Page (with theme + captcha)
├── dashboard.php       ← Main Dashboard
├── config/
│   └── db.php          ← Database connection config
├── api/
│   ├── login.php       ← Login API
│   ├── signup.php      ← Signup API
│   ├── logout.php      ← Logout
│   ├── habits.php      ← Habits CRUD API
│   ├── mood.php        ← Mood Log API
│   ├── activities.php  ← Activities API
│   ├── goals.php       ← Goals API
│   ├── notes.php       ← Journal Notes API
│   └── update_profile.php ← Profile Update API
├── css/
│   ├── signup.css      ← Signup page styles
│   └── dashboard.css   ← Dashboard styles
├── js/
│   ├── signup.js       ← Signup interactions
│   └── dashboard.js    ← Dashboard interactions & charts
└── database/
    └── softlife.sql    ← Database schema (import this)

============================================
  FEATURES
============================================

✅ Signup with Male (green) / Female (pink) themes
✅ Math captcha on signup form
✅ Secure login with session management
✅ Dashboard with 8 sections:
   - Overview (stats summary)
   - Daily Habits tracker
   - Mood Log
   - Activities log
   - Goals with progress slider
   - Personal Journal
   - Progress Analytics (charts)
   - Profile (view & edit)
✅ Progress Analytics:
   - Habit completion bar chart (7 days)
   - Mood trend line chart (7 days)
   - Activity minutes bar chart (7 days)
   - Goals progress bars
✅ Profile Section:
   - Edit username, email, date of birth, bio
   - Change password
✅ Responsive design (mobile-friendly)
✅ All data saved to MySQL database

============================================
  TECH STACK
============================================

Frontend : HTML5, CSS3, JavaScript (Vanilla)
Backend  : PHP 8+
Database : MySQL (via XAMPP)
Charts   : Chart.js (CDN)
Fonts    : Google Fonts (Playfair Display + Nunito)
