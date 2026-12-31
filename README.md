# SyncUP | Study Group Management System (Compact 4-Module Edition)

A streamlined 2-member / 4-module implementation aligned with the **Study Group Management System** EER Model and 11-Table Consolidated Relational Schema.

> The original 9-feature project remains completely untouched in `../cse370-final-main/` (database `StudyGroupSystem`).

## 4 Consolidated Modules
1. **Course & Student Management** (`STUDENT`, `COURSE`, `ENROLLMENT`) — Student registration/profiles, courses with credits, and M:N course enrollments.
2. **Study Group Management** (`STUDY_GROUP`) — Create, edit, and delete course-linked study groups with descriptions, visibility (`Public`/`Private`), creators, and automatic creator admin assignment.
3. **Group Membership & Resource Management** (`JOIN_REQUEST`, `GROUP_MEMBER`, `RESOURCE`, `UPLOADED_FILE`, `EXTERNAL_LINK`, `STUDY_GROUP_RESOURCE`) — Join request workflow (send/accept/reject), member role/status management, leave group & admin removal, and disjoint resource sharing (uploaded files + external links linked to study groups).
4. **Study Session & Meeting Management** (`STUDY_SESSION`) — Schedule, edit, complete, cancel, and delete group study sessions with dates, start times, durations, platforms, and meeting links.

## Setup & Run Locally
1. Import the schema into MySQL/MariaDB:
   ```sql
   SOURCE db.sql;
   ```
2. Start the PHP built-in server:
   ```bash
   php -d extension=pdo_mysql -S localhost:8001
   ```
3. Open `http://localhost:8001`.

## Demo Credentials
- **Student ID:** `2021001` (`Kabya Rahman`) — **Password:** `pass`
- **Student ID:** `2021002` (`Ariana Islam`) — **Password:** `pass`
- **Student ID:** `2021003` (`Mahir Ahmed`) — **Password:** `pass`
- **Student ID:** `2021004` (`Nadia Karim`) — **Password:** `pass`
