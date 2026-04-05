# ⚡ TaskFlow — XAMPP Setup Guide

## Folder Structure
```
taskflow/
├── index.php              ← Login page
├── dashboard.php          ← Role router
├── logout.php
├── database.sql           ← Run this first in phpMyAdmin
├── includes/
│   ├── db.php             ← Database connection
│   ├── auth.php           ← Login / session helpers
│   └── layout.php         ← Sidebar & HTML head
├── pages/
│   ├── sir.php            ← Director dashboard
│   ├── manager.php        ← Manager dashboard
│   └── employee.php       ← Employee dashboard
├── api/
│   └── update_status.php  ← AJAX status update
└── assets/
    ├── css/style.css
    └── js/app.js
```

---

## Step-by-Step Setup

### 1. Copy folder to XAMPP
Place the `taskflow` folder here:
```
C:\xampp\htdocs\taskflow\
```

### 2. Start XAMPP
- Open **XAMPP Control Panel**
- Start **Apache** and **MySQL**

### 3. Create Database
- Open browser → go to `http://localhost/phpmyadmin`
- Click **"New"** → create database named `taskflow`
- Click **"taskflow"** database → go to **SQL** tab
- Copy and paste the contents of `database.sql`
- Click **Go**

### 4. Open the app
```
http://localhost/taskflow/
```

---

## Demo Login Accounts
All passwords: **password123**

| Role     | Name            | Email                  |
|----------|-----------------|------------------------|
| Director | Rajesh Kumar    | sir@taskflow.com       |
| Manager  | Priya Sharma    | priya@taskflow.com     |
| Manager  | Arjun Mehta     | arjun@taskflow.com     |
| Employee | Sneha Patel     | sneha@taskflow.com     |
| Employee | Rahul Verma     | rahul@taskflow.com     |
| Employee | Kavita Nair     | kavita@taskflow.com    |
| Employee | Dev Joshi       | dev@taskflow.com       |

---

## Role Permissions

| Feature              | Director | Manager | Employee |
|----------------------|----------|---------|----------|
| See all tasks        | ✅       | ❌      | ❌       |
| See team tasks       | ✅       | ✅ (own)| ❌       |
| Assign tasks         | ❌       | ✅      | ❌       |
| Update task status   | ❌       | ❌      | ✅       |
| View progress charts | ❌       | ❌      | ✅       |

---

## Troubleshooting

**Blank page?** → Check Apache & MySQL are running in XAMPP

**DB error?** → Make sure database name is `taskflow` and you ran `database.sql`

**Login fails?** → Password is `password123` (all lowercase)

**CSS not loading?** → Make sure folder is named exactly `taskflow` inside `htdocs`
