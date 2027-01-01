# STAFZEN – Workforce Management System

**STAFZEN** is a web-based Workforce Management System designed to make employee management easier, more organized, and more efficient.

It provides a centralized platform where administrators can manage employees, departments, attendance, leaves, and workplace notices, while employees can access their own dashboard and perform their assigned activities.

🌐 **Live Demo:** https://stafzen.unaux.com/
	Admin Invitation Code for Demo Version ;- stafzen@admin

---

## About the Project

STAFZEN is developed using PHP and MySQL, with HTML5 and CSS3 for its interface.

The project follows a modern dark-and-green visual theme and provides separate experiences for administrators and employees.

The main objective is to simplify everyday workforce management through an easy-to-use web application.

## Features

### 1. Login & Authentication
- Separate sign-in for administrators and employees.
- Secure password verification.
- Session-based authentication.
- Login and logout functionality.
- Terminated employees cannot sign in.
- Employees whose status is changed back to Active or Inactive can sign in again using their existing credentials.

### 2. Dashboard & Overview
- Dedicated admin and employee dashboards.
- Important workforce information in one place.
- Overview of attendance, employees, leaves, and other activities.

### 3. Employee Management
- Add and manage employee records.
- View employee information.
- Update employee details.
- Manage employee employment status.

### 4. Department Management
- Create and manage departments.
- Organize employees according to their departments.

### 5. Attendance Management
- Employees can mark their attendance.
- Administrators can view attendance records.
- Attendance information can be used for workforce monitoring.

### 6. Leave Management
- Employees can submit leave requests.
- Administrators can review leave applications.
- Approve or reject leave requests.
- Manage employee leave information.

### 7. Notice Management
- Administrators can create and manage workplace notices.
- Employees can view published notices.

---

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and user interface |
| PHP | Backend development |
| MySQL / MariaDB | Database management |
| XAMPP | Local development server |

---

## Developers & Contributions

STAFZEN is developed by: Yug Patel & Krishil Mistry

### Yug Patel
**Contributed Features:**
- Index Page
- Login & Logout System
- Dashboard (Overview)
- Attendance Management

### Krishil Mistry
**Contributed Features:**
- Employee Management
- Department Management
- Notice Management
- Leave Management

Both developers contributed to building the STAFZEN workforce management project.

---

## How to Install and Run STAFZEN Locally

Follow these steps to run STAFZEN on your Windows laptop using XAMPP.

### Requirements

- Windows laptop or PC
- XAMPP
- Web browser
- STAFZEN project files
- STAFZEN database SQL file

### Step 1: Download XAMPP

1. Visit the official XAMPP website:
   https://www.apachefriends.org/download.html
2. Download the Windows version.
3. Run the installer.
4. Complete the installation.

### Step 2: Start XAMPP

1. Open the **XAMPP Control Panel**.
2. Find Apache and MySQL.
3. Click **Start** for both services.
4. Make sure both services are running.

### Step 3: Download STAFZEN

1. Open this GitHub repository.
2. Click the green **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.

### Step 4: Move STAFZEN into XAMPP

1. Open the folder where XAMPP is installed.
2. Open the `htdocs` folder.

   Usually:
   `C:\xampp\htdocs\`

3. Copy the extracted STAFZEN project folder into `htdocs`.

Your project structure should look similar to:

```text
C:\xampp\htdocs\STAFZEN\
```

### Step 5: Create the Database

1. Open your browser.
2. Visit:

   `http://localhost/phpmyadmin/`

3. Click **New** to create a database.
4. Enter the database name required by the project's configuration.
5. Click **Create**.
6. Select the newly created database.
7. Open the **Import** tab.
8. Choose the SQL database file included with the project.
9. Click **Import** or **Go** to execute the SQL file.

**Important:** Use the database name and SQL file supplied with the project. Do not create a different database structure manually.

### Step 6: Configure the Database Connection

1. Open the STAFZEN project folder.
2. Find the PHP database configuration file.
3. Update the database connection details according to your local XAMPP setup.

For a standard local XAMPP setup, the details are generally:

```php
Host: localhost
Username: root
Password: 
Database: Your_Database_Name
```

Make sure the database name matches the one you created in phpMyAdmin.

### Step 7: Run STAFZEN

1. Make sure Apache and MySQL are running.
2. Open your browser.
3. Visit:

   `http://localhost/STAFZEN/`

4. STAFZEN should now open on your local laptop.

---

## Live Demo

Want to experience STAFZEN without installing anything?

Visit the live demo:

**https://stafzen.unaux.com/**
	
	Admin Invitation Code for Demo Version ;- stafzen@admin

You can explore the website and experience its interface and available features.

---

## Project Limitations

- STAFZEN currently does **not support multi-company management**.
- It is not designed to maintain separate company environments or isolated company databases within one installation.
- The local installation requires XAMPP or another compatible PHP and MySQL/MariaDB environment.
- The live demo is hosted online and may differ from a locally configured installation.

---

## Important Notes

- XAMPP is intended for local development and testing, not production hosting.
- Keep your database credentials secure.
- Back up your database before making structural changes.
- Do not use real employee or confidential company information in a public demo environment.

---

## Acknowledgements

We would like to thank everyone who supported and encouraged us during the development of STAFZEN.

STAFZEN represents our effort to create a practical, organized, and user-friendly workforce management solution.

---

## Developers

**Yug Patel**  &  **Krishil Mistry**

*STAFZEN – Simplifying Workforce Management.*
