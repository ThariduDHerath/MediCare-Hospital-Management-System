# MediCare — Hospital Management System (HMS)

<p align="center">
  <img src="assets/medicare-banner.png"
       width="100%"
       alt="MediCare HMS Banner">
</p>

A modern, responsive **Hospital Management System** built with **PHP 8+**, **MySQL / MariaDB (PDO)**, **Bootstrap 5.3**, and **Chart.js**, featuring dedicated **Patient** and **Admin / Staff** portals with Light & Dark themes.

## Features

- **Role-Based Authentication & Portals**
  - **Patient Portal (`patient_portal.php`)**: Public patient registration (`register.php`), live green-highlighted **Available Doctors** directory, online appointment booking with conflict checking, and appointment cancellation.
  - **Admin / Staff Dashboard (`dashboard.php`)**: KPI summary cards, Chart.js **Appointments Overview** & **Top Departments** visualizations, and recent appointments table.
- **Full CRUD Modules**
  - **Patients**: Register, search, filter by gender, edit, and delete (`modules/patients/`).
  - **Appointments**: Book, filter (`All`, `Today`, `Pending`, `Confirmed`, `Completed`, `Cancelled`), update status, edit, and delete (`modules/appointments/`).
  - **Staff Directory**: Manage Doctors, Nurses, and Receptionists (`modules/doctors/`, `modules/nurses/`, `modules/receptionists/`).
  - **Administration**: User management (`manage_users.php`, `add_user.php`), **Reports & Analytics** (`reports.php`), and **System Settings** (`settings.php`).
- **UI/UX**
  - Deep Navy & Royal Blue design system with **Light (White) / Dark (Black)** theme switcher persisted in `localStorage`.

## Setup

1. Start **MySQL / MariaDB** and import `sql/hospital_db.sql` (creates `hospital_db`).
2. Configure database credentials in `config/database.php` if needed (default: `localhost`, `hospital_db`, `root`, empty password).
3. Run the PHP server from the project root:
   ```bash
   php -S localhost:8000
   ```
4. Open `http://localhost:8000` in your browser.

## Screenshots

### Login Page
![Login Page](screenshots/login.png)

### Admin Dashboard
![Admin Dashboard](screenshots/dashboard.png)

### Patient Portal
![Patient Portal](screenshots/patient-portal.png)

### Appointment Management
![Appointments](screenshots/appointments.png)

### Doctor Management
![Doctors](screenshots/doctors.png)

## System Architecture

![MediCare HMS System Architecture](assets/architecture.png)