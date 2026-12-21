# GLAME – Games, Learning, Activities, Measure, and Explore

## Project description

GLAME is a mobile-supported educational learning application designed for Grade 7 students. It supports learning about measurement through lessons, games, activities, measurement exercises, and investigations. It also provides teacher-facing functions for managing student learning and monitoring progress.

## Main features

- Interactive educational games
- Measurement lessons and learning materials
- Student activities and exercises
- Measurement practice and recording
- Investigation activities
- Teacher and student workflows
- Student profiles and progress tracking

## Technologies

- PHP
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- PHPMailer for email-related functions
- Android Studio for the Android package, where applicable

> The PHP, HTML, CSS, and JavaScript for some pages are intentionally kept together in their existing PHP files. The source has not been split or refactored as part of repository preparation.

## Requirements

- PHP-compatible web server (for example, XAMPP)
- PHP with the MySQLi extension enabled
- MySQL or MariaDB
- A modern web browser

## Setup instructions

1. Clone or download this repository.
2. Place the project folder in your web server's document root (for XAMPP, usually `htdocs`).
3. Create a MySQL database for GLAME.
4. Import the applicable SQL files from the `database/` folder into that database. Review the migration files and apply them in the order appropriate to your database version.
5. Copy `config.example.php` to `config.php` and enter your database host, username, password, and database name.
6. If email/password-recovery functions are needed, copy `mail_config.example.php` to `mail_config.php` and enter your SMTP email and app password.
7. Start Apache and MySQL, then open the project through your local server (for example, `http://localhost/GLAME-app/`).

## Important configuration and privacy notes

- `config.php` and `mail_config.php` are intentionally excluded from version control because they contain private credentials.
- Do not commit database passwords, SMTP passwords, API keys, or other secrets.
- User profile images and teacher-uploaded profile images are runtime data and are not included. The upload folders are retained with placeholder files.
- The repository contains database migration scripts, not necessarily a complete database backup. Use the database schema/dump supplied by the project administrator if a fresh database requires additional tables or seed data.

## Project developers

- Jumel Palang-at
- Mary Mae Dalap
- James Duriga

## Project purpose

GLAME aims to make measurement learning more interactive, practical, and meaningful for Grade 7 students while helping teachers support and monitor student learning.
