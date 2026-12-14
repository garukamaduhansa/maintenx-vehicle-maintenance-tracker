[README.md](https://github.com/user-attachments/files/36342695/README.md)
<div align="center">

# 🔧 MaintenX

### Vehicle Maintenance & Service Management System

**Keep every vehicle healthy. Track every service. Control every cost.**

[![Live Demo](https://img.shields.io/badge/Live%20Demo-Visit%20MaintenX-dc2626?style=for-the-badge&logo=googlechrome&logoColor=white)](https://maintenx.freedev.app/)
[![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-Styling-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)

<br>

<!-- Replace this banner with your own project banner if available -->
<img src="screenshots/maintenx-banner.png" alt="MaintenX project banner" width="90%">

</div>

---

## 📌 About the Project

**MaintenX** is a web-based vehicle maintenance and service management system designed to help vehicle owners keep track of their vehicles, maintenance schedules, service history, and repair expenses in one place.

Users can register vehicles, record services and repairs, monitor service intervals, and check remaining mileage before the next service. The system also provides vehicle health indicators, maintenance watchpoints, and printable vehicle summary reports.

🔗 **Live Demo:** [https://maintenx.freedev.app/](https://maintenx.freedev.app/)

---

## ✨ Key Features

| Feature | Description |
|---|---|
| 👤 User Authentication | Create an account, sign in, and manage a personal vehicle workspace. |
| 🚘 Vehicle Management | Register vehicles with registration number, brand, model, manufacture year, mileage, and service interval. |
| 🛠️ Service & Repair Logs | Record service dates, mileage, service type, cost, and notes. |
| 📊 Service Health Monitoring | Calculate remaining mileage and a service-health percentage based on the service interval. |
| 🔔 Maintenance Status | Identify vehicles as **Healthy**, **Due Soon**, or **Service Due**. |
| 🔍 Model & Year Watchpoints | View model- and age-related maintenance notes for supported vehicles. |
| 💰 Workshop Cost Tracking | View service expenses and total maintenance spending. |
| 📄 Vehicle Summary Report | Generate a vehicle-specific report and print or save it as a PDF. |
| 🌓 Light & Dark Mode | Switch between light and dark themes. |
| 🛡️ Admin Panel | Manage user accounts, roles, and fleet records. |
| 📱 Responsive Interface | Use the system on desktop and mobile screen sizes. |

---

## 🖥️ Screenshots

> Add your actual application screenshots to the `screenshots/` folder and keep the filenames below. These image slots are ready for your screenshots.

<div align="center">

### 1. Home Page
<img src="screenshots/home-page.png" alt="MaintenX home page" width="90%">

### 2. User Dashboard & Fleet Garage
<img src="screenshots/dashboard.png" alt="MaintenX dashboard and fleet garage" width="90%">

### 3. User Login
<img src="screenshots/user-login.png" alt="user-login form" width="90%">

### 3. Vehicle Registration
<img src="screenshots/vehicle-registration.png" alt="Vehicle registration form" width="90%">

### 5. Vehicle Summary Report
<img src="screenshots/vehicle-report.png" alt="Vehicle summary report" width="90%">

### 5. Vehicle Summary Report PDF download
<img src="screenshots/vehicle-reportpdf.png" alt="Vehicle summarypdf" width="90%">

### 6. Admin Panel
<img src="screenshots/admin-panel.png" alt="MaintenX admin panel" width="90%">

</div>

---

## 🧰 Technologies Used

- **PHP** – Server-side application logic and form processing.
- **MySQL** – Relational database for user accounts, vehicles, and service records.
- **HTML5** – Application structure.
- **Tailwind CSS** – Responsive UI styling.
- **JavaScript** – Interactive interface behaviour and dynamic vehicle-related features.
- **CSS3** – Custom styling, transitions, and theme support.

---

## ⚙️ Getting Started

Follow these steps to run MaintenX locally.

### Prerequisites

- PHP 8.x (or a compatible PHP version)
- MySQL
- Apache or another PHP-compatible web server (XAMPP is suitable)
- A web browser

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/garukamaduhansa/maintenx-vehicle-maintenance-tracker.git
   ```

2. **Move into the project folder**
   ```bash
   cd YOUR-REPOSITORY
   ```

3. **Create a MySQL database**

   Create a database using phpMyAdmin or your MySQL client.

4. **Configure the database connection**

   Update the database credentials in `db.php` to match your local MySQL setup.

5. **Place the project in your local server directory**

   For XAMPP, copy the project folder into:
   ```text
   C:\xampp\htdocs\
   ```

6. **Run the application**

   Start Apache and MySQL from the XAMPP Control Panel, then open:
   ```text
   http://localhost/YOUR-REPOSITORY/
   ```

> **Database note:** The application expects the required vehicle and service-log tables to be available. Check your project database setup or SQL file before the first run.

---

## 🔐 Account & Security Notes

- User passwords are stored using PHP's `password_hash()` and checked with `password_verify()`.
- Database operations use prepared statements in the application flows.
- Vehicle records are associated with user accounts.
- The application includes an administrator role for account and fleet management.

**Before publishing or deploying:** configure your own database credentials, review the initial administrator setup, and change any default credentials. Never commit real passwords, database secrets, or private configuration files to GitHub.

---

## 📁 Suggested Project Structure

```text
MaintenX/
│
├── assets/
│   ├── hero/
│   └── ...
│
├── screenshots/
│   ├── maintenx-banner.png
│   ├── home-page.png
│   ├── dashboard.png
│   ├── vehicle-registration.png
│   ├── user-logging.png
│   ├── vehicle-report.png
|   ├── Vehicle Summary Report PDF download.png
│   └── admin-panel.png
│
├── db.php
├── index.php
└── README.md
```

*The structure above is illustrative. Keep the actual files and folders from your project.*

---

## 🚀 Future Improvements

Potential enhancements for future versions:

- Email or in-app reminders for upcoming service dates and mileage.
- Exportable maintenance and expense analytics.
- More advanced search and filtering for service records.
- Additional vehicle makes, models, and maintenance reference data.

---

## 👨‍💻 Developer

**Garuka Maduhansa**  
ICT Undergraduate | Web Development & UI/UX Design

- **Live Project:** [MaintenX](https://maintenx.freedev.app/)
- **GitHub:** [github.com/garukamaduhansa](https://github.com/garukamaduhansa)

---

<div align="center">

**If you find this project interesting, consider giving it a ⭐ on GitHub.**

*Built with care to make vehicle maintenance easier.*

</div>
