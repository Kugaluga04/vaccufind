<div align="center">

# 💉 VaccuFind

### A vaccination scheduling system for Barbados, built as a university group project

*Patients register online. The system ranks them, matches each one to a safe vaccine, and books their appointments.*

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-jQuery-F7DF1E?logo=javascript&logoColor=black)
![Bootstrap](https://img.shields.io/badge/Bootstrap-4-7952B3?logo=bootstrap&logoColor=white)
![Status](https://img.shields.io/badge/status-portfolio%20project-success)
![Course](https://img.shields.io/badge/UWI%20Cave%20Hill-COMP%202225-blue)

[Features](#-features) · [How it works](#-how-it-works) · [Quick start](#-quick-start-on-your-computer) · [Deploy](#-put-it-on-a-web-host) · [Files](#-whats-in-the-project) · [Troubleshooting](#-troubleshooting)

</div>

---

## 📖 Table of contents

1. [About the project](#-about-the-project)
2. [Features](#-features)
3. [How it works](#-how-it-works)
4. [Screenshots](#-screenshots)
5. [Tech stack](#-tech-stack)
6. [Quick start on your computer](#-quick-start-on-your-computer)
7. [Logins and demo data](#-logins-and-demo-data)
8. [Put it on a web host](#-put-it-on-a-web-host)
9. [Using the admin area](#-using-the-admin-area)
10. [What's in the project](#-whats-in-the-project)
11. [Database](#-database)
12. [Security notes](#-security-notes)
13. [Troubleshooting](#-troubleshooting)
14. [Contributing and code rules](#-contributing-and-code-rules)
15. [Team and credits](#-team-and-credits)

---

## 🎯 About the project

During the COVID-19 vaccine rollout, who gets vaccinated first, with which vaccine, and when are hard questions to answer fairly. **VaccuFind** answers them with clear rules:

* ✅ Priority groups are served first (medical workers, essential workers, the elderly, people with medical conditions).
* ✅ A patient is **never booked for a vaccine that clashes** with their medical conditions or allergies.
* ✅ Admins schedule whole batches of appointments in one step, and every patient gets a date **and time**.
* ✅ Second doses are booked automatically after the right number of days.

It was written in 2021 by a team of eight students for the **Software Engineering** course (COMP 2225) at the **University of the West Indies, Cave Hill**, and has since been upgraded for portfolio use.

---

## ✨ Features

### 👤 For patients
| | |
|---|---|
| 📝 **Online registration** | One form: name, ID or passport, date of birth, contact details, medical conditions and allergies |
| 🏷️ **Automatic priority tag** | The system works out the patient's priority group at sign-up |
| ⏳ **Waiting list** | Patients join the list at once and are scheduled in priority order |

### 🛠️ For admins
| | |
|---|---|
| 🔍 **Search** | By patient ID, or by first name, last name, or both (partial names work: `ann` finds *Joanne*) |
| 📋 **Lists with pages** | Patients, waiting list, vaccines, medical workers, essential workers and notifications, **20 per page** with `<` `>` buttons |
| 📅 **Schedule Patients pop-up** | Pick a date, a start time, how many patients, and the minutes between patients |
| 🔔 **Notifications panel** | *"[#12] Jane Doe is scheduled for Mon 30 Nov 2026 at 9:10 AM - Pfizer-BioNTech (dose 1 of 2)"* |
| ✔️ **Complete appointment** | Records a dose, then books the next dose or marks the patient **Vaccinated** |
| 💊 **Vaccine stock** | Add vaccine types, doses in stock, days between doses, and the conditions that rule each vaccine out |
| 👩‍⚕️ **Worker lists** | Medical and essential workers get higher priority when their National ID matches a patient |
| ⚙️ **Settings** | Default batch size, default days until the first appointment, and the "elderly" age |

### 🔐 For super admins
| | |
|---|---|
| ➕ **Create admins** | Make normal or super admin accounts, with a clear green **created** or red **NOT created** message |
| 🛡️ **Protected page** | Normal admins who type the super admin address are turned back |

### 🧰 Built in
* 🌗 **Demo data** with 80 invented patients, one click to load or remove
* 🔒 Prepared statements (SQL injection protection), login throttling (5 wrong tries = 10 minute wait)
* 🙈 No public "Admin Login" button (see [Security notes](#-security-notes))

---

## ⚙️ How it works

```mermaid
flowchart LR
    A[👤 Patient registers] --> B{Priority tag}
    B -->|1| T1[Medical worker]
    B -->|2| T2[Essential worker]
    B -->|3| T3[Elderly]
    B -->|4| T4[Medical condition]
    B -->|5| T5[Everyone else]
    T1 & T2 & T3 & T4 & T5 --> W[⏳ Waiting list]
    W --> S[📅 Admin: Schedule Patients]
    S --> V{Safe vaccine in stock?}
    V -->|yes| AP[🗓️ Appointment date and time]
    V -->|no| W
    AP --> N[🔔 Notification]
    AP --> C[✔️ Admin: Complete Appointment]
    C -->|more doses| AP
    C -->|last dose| D[💉 Vaccinated]
```

### The priority tags
| Tag | Group | How the system knows |
|:---:|---|---|
| **1** | Medical worker | National ID is on the **Medical Workers List** |
| **2** | Essential worker | National ID is on the **Essential Workers List** |
| **3** | Elderly | Age is at or above the setting (65 by default) |
| **4** | Medical condition | At least one medical condition was selected |
| **5** | Everyone else | None of the above |

A patient who fits several groups gets the **most urgent (lowest) tag**. The waiting list is sorted by tag, then by who joined first.

### How a vaccine is chosen
For each patient, from the top of the waiting list, the system looks at every vaccine in order and picks the first one that **(1)** has enough doses left for one patient and **(2)** has no "medical constraint" matching the patient's conditions or allergies. If none fits, the patient stays on the waiting list and the pop-up tells the admin.

---

## 🖼️ Screenshots

<!--
  ADD YOUR SCREENSHOTS HERE
  1. Make a folder called docs/screenshots and save your images in it (for example home.png and waiting-list.png).
  2. Delete the line that says "Screenshots coming soon", then add a table like this one (one image per cell):

  | Home page | Patient registration |
  |:---:|:---:|
  | ![Home](docs/screenshots/home.png) | ![Registration](docs/screenshots/registration.png) |
-->

 | Home Page | Patient Registration |
 |:---:|:---:|
 | ![Home](screenshots/vaccufind_img_1.jpg) | ![Registration](screenshots/vaccufind_img_2.jpg) |
 
 | Admin Login | Admin Console: Waiting List |
 |:---:|:---:|
 | ![Admin Login](screenshots/vaccufind_img_3.jpg) | ![Admin Console: Waiting List](screenshots/vaccufind_img_4.jpg) |
 
 | Add Vaccine Form | Patient Search and Details Pop-up |
 |:---:|:---:|
 | ![Add Vaccine Form](screenshots/vaccufind_img_5.jpg) | ![Patient Search and Details Pop-up](screenshots/vaccufind_img_6.jpg) |
 
 | Settings Panel | Super Admin Console |
 |:---:|:---:|
 | ![Settings](screenshots/vaccufind_img_7.jpg) | ![Super Admin Console](screenshots/vaccufind_img_8.jpg) |

---

## 🧱 Tech stack

| Layer | Technology |
|---|---|
| Server code | **PHP 8** (plain PHP with `mysqli`, no framework) |
| Database | **MySQL / MariaDB** |
| Browser code | **JavaScript** and **jQuery** (AJAX for lists and the schedule pop-up) |
| Pages and style | **HTML5**, **CSS3**, **Bootstrap 4** (page layout made with Mobirise) |
| Tools | **XAMPP** (local server), **phpMyAdmin**, **Git** |

---

## 🚀 Quick start on your computer

You need **XAMPP** (free, from apachefriends.org) with PHP 8.x, and **Git** if you are cloning.

1. **Get the code**
   ```bash
   git clone https://github.com/YOUR-USERNAME/vaccufind.git
   ```
   Put the folder in `C:\xampp\htdocs\` and name it `Vaccufind`.

2. **Start the servers.** In the XAMPP Control Panel click **Start** next to **Apache** and **MySQL**.

3. **Create a database user.** Open `http://localhost/phpmyadmin`, click the **SQL** tab, paste this and click **Go** (change the password to your own):
   ```sql
   CREATE USER 'vaccufind'@'127.0.0.1' IDENTIFIED BY 'pick-a-password';
   GRANT ALL PRIVILEGES ON *.* TO 'vaccufind'@'127.0.0.1';
   ```

4. **Make your private settings file.** Copy `config.example.php` and name the copy **`config.php`**. Open it and fill in the database password from step 3 and a strong `initial_admin_password`.
   > `config.php` holds your passwords. It is listed in `.gitignore`, so Git never uploads it.

5. **Build the database.** Open `http://localhost/Vaccufind/php/createDatabase.php` **once**. You should see nine "created successfully" lines.

6. **Open the site.**
   * Patients: `http://localhost/Vaccufind/index.html`
   * Admins: `http://localhost/Vaccufind/admin/admin_login.php`

7. **Optional: fill it with demo data.** Log in as `root`, then open `http://localhost/Vaccufind/php/loadDemoData.php`.

> **Older database?** If you built your database before the Schedule Patients pop-up existed, open `php/upgradeDatabase.php` once. It adds the missing `appointmentTime` column.

---

## 🔑 Logins and demo data

| Account | Username | Password | Notes |
|---|---|---|---|
| First admin (super admin) | `root` | the `initial_admin_password` from your `config.php` | Made by `createDatabase.php` |
| Demo admin | `demoadmin` | `DemoPass123` | Only exists after loading demo data. **Public**, so delete it on a live site |

**Demo data** (`demo/demo_data.sql`): 80 invented patients (38 waiting, 14 with a first appointment, 12 waiting for dose 2, 16 fully vaccinated), 8 medical workers, 8 essential workers and 3 vaccines. Appointment dates are relative to the day you load it, so Notifications always look current.

* **Load:** log in as super admin and open `php/loadDemoData.php`, or import `demo/demo_data.sql` in phpMyAdmin.
* **Remove:** open `php/loadDemoData.php?action=clear` (only the fake rows are removed).
* Every name, ID number, phone number and address is **invented**. The vaccine "medical constraints" are made up for the demo and are **not medical advice**.

---

## 🌍 Put it on a web host

Works on any host with PHP 8 and MySQL. The steps below use a free host such as InfinityFree.

1. **Make a database** in the host's control panel (**MySQL Databases**). Write down the **host name** (it is *not* `localhost`), **database name**, **user name** and **password**.
2. **Make `config.php`** on your computer from `config.example.php` with those four values and a strong `initial_admin_password`.
3. **Upload** these using the host's File Manager or an FTP program (such as FileZilla):
   * `index.html`, `registration.php`, `config.php`, and the folders `assets/`, `admin/`, `php/`
4. **Build the database:** open `https://your-site/php/createDatabase.php` once.
5. **Delete from the server:** `php/createDatabase.php`, `php/upgradeDatabase.php`, `php/loadDemoData.php` and the `demo/` folder (the demo folder contains a public demo password).
6. **Edit the contact details** in `index.html` (search for `CONTACTS`). The shared copy holds placeholders.
7. **Use HTTPS** and bookmark `https://your-site/admin/admin_login.php`.

> ⚠️ **Never upload** `README.md`, any `.git` folder, or planning documents to the live site. `config.php` goes to the host but must **never** go to GitHub.

---

## 🧭 Using the admin area

After logging in you see a menu on the left. Click a button to open its panel; click it again to go back.

| Menu button | What it does |
|---|---|
| **Search by ID or Name** | Find a patient. Type a first name, a last name, or both |
| **Patient List** | Everyone registered. Click any cell to open the patient's details pop-up |
| **Waiting List** | Patients not yet scheduled, in priority order, plus the **Schedule Patients** button |
| **Notifications Panel** | Every scheduled appointment, soonest first. `[TODAY]` and `[OVERDUE]` are marked |
| **Medical / Essential Workers List** | Who is on each list, and whether they have registered as a patient |
| **Essential / Medical Workers Form** | Add a worker (and upgrade a matching patient's tag) |
| **Vaccine Type Form / Vaccine List** | Add vaccines and see how many doses remain |
| **Settings** | Batch size, days until first appointment, elderly age |
| **Create Admin / Create Super Admin** | *(super admin only)* Make new accounts |

**To schedule patients:** Waiting List → **Schedule Patients** → choose the date, first appointment time, number of patients and minutes between patients → **Schedule**. The pop-up lists who was booked (and who could not be), and the Notifications Panel updates.

**To finish a visit:** open the patient (click their name) → **Complete Appointment**.

---

## 📁 What's in the project

```text
Vaccufind/
├── index.html                 Public home page
├── registration.php           Patient registration form
├── config.example.php         Template for your private settings (copy to config.php)
├── .gitignore                 Keeps config.php and clutter out of Git
├── php/                       Public-side PHP
│   ├── connect.php              Opens the database connection (reads config.php)
│   ├── createDatabase.php       Builds the tables. Run once, then delete from a live server
│   ├── upgradeDatabase.php      Adds newer columns to an older database
│   ├── patientRegistration.php  Checks the form, tags the patient, adds them to the waiting list
│   └── loadDemoData.php         Super admin only: load or remove the demo data
├── admin/
│   ├── admin_login.php          Login page
│   ├── admin_console.php        Admin dashboard
│   ├── super_admin_console.php  Super admin dashboard
│   ├── assets/form/             panel_switcher.js, overlay.js, pagination.js
│   └── php/                     Everything the dashboards call (see below)
├── demo/                      demo_data.sql and demo_clear.sql
└── assets/                    Generated Mobirise/Bootstrap files (not edited by hand)
```

<details>
<summary><b>📚 Every file in <code>admin/php/</code> (click to open)</b></summary>

| File | What it does |
|---|---|
| `connect.php` | Opens the database connection (reads `config.php`) |
| `auth_guard.php` | `isAdminLoggedIn()`, `isSuperAdminLoggedIn()`, `requireSuperAdmin()`: use these to protect any new page |
| `flash.php` | One-time green/red messages after a form is sent |
| `admin_login_validate.php` | Checks the login form, throttles repeated wrong passwords, sends admins to the right dashboard |
| `super_admin_login_validate.php` | Helper: is this account also a super admin? |
| `admin_logout.php`, `super_admin_logout.php` | Log out |
| `account_creator.php`, `create_admin.php`, `create_super_admin.php` | Validate and save new admin accounts, then return to the same form with a message |
| `patient_rows.php` | Turns database rows into the table rows used by every patient list |
| `patientInfoTable.php`, `waitingListTable.php` | Fill the Patient List and Waiting List |
| `searchedPatientByID.php`, `searchedPatientByName.php`, `searchPatientID.php` | Search and load a single patient |
| `handleOverlayID.php` | Builds the patient details pop-up |
| `scheduleModal.php` | The Schedule Patients pop-up (HTML and JavaScript) |
| `scheduleAppointment.php` | Books appointments for the top of the waiting list and answers with JSON |
| `completeAppointment.php` | Records a dose, books the next one or marks the patient vaccinated |
| `notifyHandler.php` | Builds the Notifications Panel |
| `medicalWorkersTable.php`, `essentialWorkersTable.php`, `worker_list_helper.php` | Fill the two worker lists |
| `enterMedicalWorker.php`, `enterEssentialWorker.php` (+ `_super` versions) | Save a worker and upgrade a matching patient's tag |
| `vaccineEntry.php` (+ `_super`), `vaccineInfoTable.php` | Add vaccines and list them |
| `settingsDisplay.php`, `settingsHandler.php` | Show and save the three settings |
| `updateInfo.php` | `updatePatient()` and `updateVaccine()` (prepared statements) |

The `_super` files only change which dashboard you return to.
</details>

<details>
<summary><b>🧩 The JavaScript files (click to open)</b></summary>

| File | What it does |
|---|---|
| `panel_switcher.js` | Shows one panel at a time. To add a panel, add its id to `ALL_PANELS` and add a one-line function |
| `overlay.js` | Opens and closes pop-ups. A pop-up closes only when you click the dark area **outside** the white box |
| `pagination.js` | Splits every list into pages of 20 with `<` and `>`. Change `PAGE_SIZE` to change the size |
</details>

---

## 🗄️ Database

```mermaid
erDiagram
    VACCINE ||--o{ PATIENT : "given to"
    PATIENT ||--o| WAITING : "may be on"
    MEDICALWORKERS }o..o{ PATIENT : "same National ID"
    ESSENTIALWORKERS }o..o{ PATIENT : "same National ID"
    ADMINLOGIN ||--o| SUPERADMINLOGIN : "super admin has both"
    PATIENT {
        int patientID PK
        text nid
        text passportNumber
        int tag
        int vaccineGivenID FK
        int noOfDosesRemaining
        date appointmentDate
        time appointmentTime
    }
    VACCINE {
        int vaccineID PK
        text vaccineName
        int noOfDosesRequired
        int lengthOfTimeBetweenDoses
        int noOfDosesAvailable
        text medicalConstraints
    }
    WAITING {
        int waitingID PK
        int patientID FK
        datetime dateAdded
    }
```

| Table | Holds |
|---|---|
| `patient` | Every registered patient: details, tag, vaccine given, doses remaining (`-1` = vaccinated), next appointment date and time |
| `waiting` | Patients waiting for an appointment, and when they joined |
| `vaccine` | Vaccine types: doses needed, days between doses, stock, conditions that rule it out |
| `medicalworkers`, `essentialworkers` | Worker names and National IDs |
| `adminlogin`, `superadminlogin` | Login accounts. A super admin has a row in **both** |
| `settings` | `selectFromWaiting`, `daysUntilAppointment`, `elderlyAge` |
| `login_attempts` | Failed logins, used for the 10-minute lock-out (created automatically) |

---

## 🔒 Security notes

**What is protected**
* All SQL that includes user input uses **prepared statements**.
* Admin pages and every form handler check who is logged in. Only a **super admin** can open the super admin page or create accounts.
* After **5 wrong passwords** from one address, logins are refused for 10 minutes.
* The login page asks search engines not to list it (`noindex`).
* Database passwords live in `config.php`, which is **not** in the repository.

**The hidden admin login.** Visitors see no "Admin Login" button. Admins bookmark `admin/admin_login.php`, or click the copyright line at the bottom of `index.html` **5 times**. This only *hides* the link. Because this code is public, treat the real protection as your **strong password** and **HTTPS**.

**Known limits (honest list)**
* ⚠️ Passwords are stored as **plain text** (the original course design). A next version should use `password_hash()` and `password_verify()`.
* ⚠️ There is no CSRF protection on the forms and no email-based password reset.
* ⚠️ The public demo lets anyone register patients, so use made-up details and clear the data now and then.

**Before you publish your own copy:** set a strong `initial_admin_password`, delete the setup files listed in [Put it on a web host](#-put-it-on-a-web-host), and replace the placeholder contact details in `index.html`.

---

## 🩺 Troubleshooting

| Problem | Fix |
|---|---|
| `config.php is missing` | Copy `config.example.php` to `config.php` and fill it in |
| `Connection failed: Connection refused` | The host name in `config.php` is wrong. On a web host it is **not** `127.0.0.1` or `localhost`; copy it from the host's MySQL page |
| `Connection failed: Access denied` | Wrong database user name or password in `config.php` |
| Blank page, or "table doesn't exist" | Run `php/createDatabase.php` once |
| `errno 150 Foreign key constraint is incorrectly formed` | The host created the tables with the wrong engine. In phpMyAdmin run `ALTER TABLE tablename ENGINE=InnoDB;` for each table (or drop the tables and run `createDatabase.php` again) |
| Schedule pop-up says a column is missing | Open `php/upgradeDatabase.php` once |
| Demo loader says a table or column is missing | Its message names the table and column. Run `createDatabase.php` or `upgradeDatabase.php` as it suggests |
| "Headers already sent" | Something printed text before a redirect. Remove stray `echo` lines or spaces before `<?php` |
| Normal admin cannot open the super admin page | That is on purpose. Log in with a super admin account |
| Locked out after wrong passwords | Wait 10 minutes, or in phpMyAdmin run `DELETE FROM login_attempts;` |
| Page looks old after an update | Press **Ctrl + F5** to clear the cached CSS and JavaScript |

---

## 🤝 Contributing and code rules

Fork the repo, make a branch, and open a pull request. Please follow these rules so the code stays easy to read:

1. **Every file starts with a comment** that says what the file is for, in one or two plain sentences.
2. **Every function has a comment** above it: what it does, what it needs, what it gives back.
3. **Comment each section or tricky line** in short, plain sentences. Explain *why*, not just *what*.
4. In HTML put `<!-- ... -->` before each section, form field and pop-up. In SQL use `--` after each column.
5. Use **prepared statements** (`$conn->prepare(...)` and `bind_param`) for any SQL that includes user input.
6. Use `htmlspecialchars()` when printing anything a user typed.
7. Protect every new admin page or handler with `auth_guard.php`.
8. Use **lowercase table names** (Linux hosts care about capital letters).
9. After a form is sent, redirect back with `flashSet()` so the user can see whether it worked.
10. **Never commit passwords.** Keep them in `config.php`.

### Ideas for the next version
- [ ] CSRF tokens on every form
- [ ] Email or SMS reminders for appointments
- [ ] Export the waiting list and appointments to CSV
- [ ] Automated tests

---

## 👥 Team and credits

Built in 2021 by **Team CyberTraq** for COMP 2225 Software Engineering, University of the West Indies, Cave Hill.

* Maintained and upgraded by **Romaine** ([@Kugaluga04](https://github.com/Kugaluga04)): admin console, logins, patient search, the Schedule Patients pop-up, worker lists, paging, demo data and the 2026 upgrades.
* Original teammates: Nathan Corbin, Nathan Tull, Tristan Atkinson, Eric Clarke, Joel Thompson, Noah Haynes, Brian Dorant

Layout built with [Mobirise](https://mobirise.com) and [Bootstrap 4](https://getbootstrap.com).

> 📌 This is an educational project and is **not** a real medical or government system. It does not give medical advice.

<div align="center">

⭐ If this project helped you, consider giving it a star.

</div>
