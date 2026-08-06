# ☁️ EduCloud

EduCloud is a school-oriented cloud storage system built with **PHP**, **MySQL**, **HTML**, **CSS**, and **JavaScript**. Upload and organize files, collaborate in groups, share with classmates, and manage users with role-based access — all runnable on **XAMPP** or shared hosting such as iFastNet.

---

## ✨ Features

### 👤 Role-based access
Four roles — **Admin**, **Principal**, **Teacher**, and **User** — each with a tailored dashboard and permissions. Admins manage the whole system; principals get read-only oversight; teachers and users work in personal space and joined groups.

### 📁 Personal files & folders
Upload files (multi-file supported), create folders, browse your library, move/copy items, and run bulk actions (download, delete, move, copy) from a clear file manager UI.

### 👥 Groups & collaboration
Create or join groups, manage members and join requests, use group folders, and control who can invite, edit, or delete shared content (owner / group admin / member rules).

### 🤝 File sharing
Send share requests to other users, accept or decline incoming shares, and keep shared items organized without exposing admin/principal accounts as share targets.

### 🔔 Notifications & search
Stay updated on invites and share activity, and find files quickly with global / API search across your accessible content.

### 🌐 Bilingual UI & themes
Switch between **中文** and **English**, pick light/dark theme modes, and customize background settings. An in-app **User Manual** explains each role’s dashboard and common tasks.

### 🛠️ Admin tools
Admins can manage users and roles, oversee all files/folders/groups, tune system settings, and run maintenance helpers (e.g. orphaned-file checks) from the admin dashboard.

---

## 🏗️ Tech Stack

| Category | Technology |
|---|---|
| 🖥️ Frontend | HTML5, CSS3, JavaScript |
| 🔙 Backend | PHP |
| 🗄️ Database | MySQL (required) |
| 🏠 Local Server | XAMPP (Apache + MySQL) |
| ☁️ Hosting | Shared hosting friendly (e.g. iFastNet) |

---

## 📁 Project Structure

```
EduCloud/
├── index.php
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── admin_dashboard.php
├── principal_dashboard.php
├── all_files.php
├── all_folders.php
├── all_groups.php
├── all_users.php
├── share.php
├── upload.php
├── notifications.php
├── global_search.php
├── user_manual.php
├── settings.php
├── profile.php
├── languages.php
├── theme.css
├── db.php
├── includes/
│   ├── bulk_move_copy_helpers.php
│   └── bulk_move_copy_modals.php
├── uploads/
├── assets/
│   └── screenshots/
└── README.md
```

---

## ⬇️ Download & Run on Localhost

1. Download this project from GitHub:  
   **[Code → Download ZIP](https://github.com/dljk0927prog/EduCloud)**  
   or clone:
   ```bash
   git clone https://github.com/dljk0927prog/EduCloud.git
   ```
2. Extract the ZIP (if downloaded), then rename the folder to `EduCloud`.
3. Put the folder into XAMPP:
   ```
   C:\xampp\htdocs\EduCloud\
   ```
4. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
5. In phpMyAdmin, create a database named `drive` (or match the name in `db.php`).
6. Set DB credentials in `db.php` (`localhost` / `root` / password / database name).
7. Import your MySQL dump if you have one, or open the setup/repair PHP scripts in the browser once to create missing tables (e.g. `create_missing_tables.php`).
8. Open your browser and go to:
   ```
   http://localhost/EduCloud/
   ```

That’s it — you can start using the system right away.

> **iFastNet / shared hosting tip:** create the database in cPanel first, select it in phpMyAdmin, import your **tables-only** SQL dump, then update `DB_*` / connection settings in `db.php`. Do not rely on `CREATE DATABASE` inside the import on shared hosting.

---

## 🚀 How to Use the System

### 1) Welcome & sign in
1. Open `http://localhost/EduCloud/` and enter the system.
2. Register a new account, or log in with an existing user.
3. You are redirected to the dashboard that matches your role (admin / principal / user).

### 2) Manage personal storage
1. From the dashboard, open **My Files** / **Folders**.
2. Upload files, create folders, and organize with move / copy / bulk actions.
3. Use search when your library grows.

### 3) Collaborate in groups
1. Create a group or request to join an existing one.
2. Upload into group folders and manage members (invite, approve requests, set group admins).
3. Permissions follow owner → group admin → member rules for edit/delete.

### 4) Share with other users
1. Open **Share**, pick a recipient, and send a share request.
2. The other user accepts or declines from notifications / share inbox.
3. Shared items appear under shared views once accepted.

### 5) Admin & principal oversight
- **Admin:** manage users/roles, all files, groups, and system settings.
- **Principal:** browse system-wide stats and content in read-only mode.
- Open the in-app **User Manual** anytime for role-specific guidance.

---

## 🖼️ Project Screenshots

| Welcome | Login |
|---|---|
| ![Welcome](assets/screenshots/home.png) | ![Login](assets/screenshots/login.png) |

| User Dashboard | Files |
|---|---|
| ![Dashboard](assets/screenshots/dashboard.png) | ![Files](assets/screenshots/files.png) |

| Group | Admin Dashboard |
|---|---|
| ![Group](assets/screenshots/group.png) | ![Admin](assets/screenshots/admin.png) |

---

## 🎬 Demo Video

👉 **[Watch Demo Video](https://drive.google.com/file/d/1xF6p-yr77TdSdPGtFhlg-F40U6W6n61O/view?usp=sharing)**

---

## 📺 Demo / Links

| Resource | Link |
|---|---|
| 🎬 Demo Video | [Watch](https://drive.google.com/file/d/1xF6p-yr77TdSdPGtFhlg-F40U6W6n61O/view?usp=sharing) |
| 💻 Local (XAMPP) | `http://localhost/EduCloud/` |
| 📦 GitHub Repository | [dljk0927prog/EduCloud](https://github.com/dljk0927prog/EduCloud) |

---

## ✅ Quick Test Plan

- [ ] Open welcome page and reach login/register
- [ ] Register / log in and land on the correct role dashboard
- [ ] Upload a file and create a folder
- [ ] Create or join a group and upload into a group folder
- [ ] Send and accept a share request
- [ ] Switch language (中文 / English) and theme
- [ ] As admin, open user management and system overview

---

## 📄 License / Copyright

Copyright © 2026 Desmond Liew. All Rights Reserved.

---

⭐ If this project helps you, please star the repository!  
✨ Feel free to explore, fork, and improve it.