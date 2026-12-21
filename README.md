# GLAME — Games, Learning, Activities, Measure, and Explore

## Project description
GLAME is a mobile-supported educational application designed for Grade 7 students. It helps students learn and practice measurement through lessons, games, activities, exercises, and investigations. Teacher-facing features support student learning and progress monitoring.

## Repository contents

- `web-app/` — PHP, HTML, CSS, and JavaScript application source code, including existing database migration scripts and PHPMailer library.
- `android-app/GLAME/` — Android Studio project source code for the GLAME Android application.
- `database/glame_database_schema_only.sql` — sanitized database schema (structure only; no student, teacher, or other user records).

## Technologies
PHP, MySQL/MariaDB, HTML, CSS, JavaScript, Android Studio, Kotlin, and PHPMailer.

## Web application setup

1. Install XAMPP (or another PHP and MySQL/MariaDB environment) with PHP's MySQLi extension enabled.
2. Copy the `web-app` folder into the server document root (for XAMPP, usually `htdocs`). You may rename the folder to `GLAME-app` if desired.
3. Create a new empty MySQL/MariaDB database.
4. Import `database/glame_database_schema_only.sql` into the database to create the tables. Review and apply any additional SQL migration files in `web-app/database/` and the root-level migration file in `web-app/` only if required by the version of the database you are setting up.
5. In `web-app/`, copy `config.example.php` to `config.php` and enter your own database host, username, password, and database name.
6. If email/password-recovery features are needed, copy `mail_config.example.php` to `mail_config.php` and enter your own SMTP credentials.
7. Start Apache and MySQL/MariaDB, then open the application in a browser, for example `http://localhost/web-app/` (or the folder name you chose).

## Android Studio setup

1. Open `android-app/GLAME/` in Android Studio.
2. Allow Gradle sync to complete and install the required Android SDK components if prompted.
3. Configure and run the project on an Android device or emulator.
4. The Android app connects to the web application, so ensure the PHP site is deployed and reachable at the URL configured in the Android source before testing the app.

## Security and privacy

- The original database export contained personal information and was intentionally **not** included. The included SQL file contains database structure only and does not contain user records or password hashes.
- Real database and SMTP credential files (`config.php` and `mail_config.php`) are excluded. Use the example templates and your own credentials.
- Runtime profile uploads are excluded; empty upload folders are retained where needed.
- Do not commit real passwords, app passwords, API keys, student records, teacher records, or private uploads.

## Project developers

- Jumel Palang-at
- Mary Mae Dalap
- James Duriga

## Notes

The source files are preserved in their existing organization. Some PHP pages contain PHP, HTML, CSS, and JavaScript together; these files have not been refactored as part of this repository package. The schema-only SQL file creates table structures but does not restore existing accounts or activity history.
