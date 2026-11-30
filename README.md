<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

## Grading system setup

The grading system is under development. The current increment includes the grading calculator, authentication, administrator-managed teacher accounts and student profiles, academic catalogs, teacher-owned class records and enrollment, per-class grading configurations, and score entry. Reports and exports are not yet available.

Review the configured database and back it up before running migrations. New registrations are unapproved and cannot manage teachers. To set up the first administrator, register an account and run this command locally, replacing the argument with that account's email:

```shell
php artisan migrate
php artisan users:promote-administrator account@example.test
```

Only trusted system operators should have command-line access. Administrators can create teachers or approve registered accounts from the Teachers page. No default administrator password is seeded. Existing accounts remain unapproved until explicitly assigned a role.

Administrators can manage academic years, semesters, courses, year levels, sections, and subjects under Academics. Create the course and year level before its sections. A course or year level cannot be deleted while a section uses it.

Administrators can add, edit, archive, and restore student profiles. Student numbers remain reserved while archived. To import students, upload a UTF-8 CSV or .xlsx file with the columns `student_number,first_name,middle_name,last_name` in that order. The first worksheet is used, middle names may be blank, and student numbers should be formatted as text to preserve leading zeroes. Imports are limited to 2,000 rows and 5 MB; duplicate numbers and invalid rows are skipped and reported. The web server's PHP runtime requires the ZIP extension for Excel files.

Administrators may assign one current section to a student, either in the student form or to newly imported students as a batch. The year level and course come from that section. Existing students and the four-column import remain valid without a section; skipped duplicates are not reassigned.

Teachers create class records for their own subjects, academic years, semesters, and sections. They may enroll an active student by student number or enroll all active students currently assigned to the class section. Only enrolled students appear in a teacher's class; teachers cannot access another teacher's records. Administrators may view all class records. Changing a student's current section or archiving the student does not remove existing class enrollments. A teacher can explicitly remove an enrollment. Accounts and catalog entries referenced by class records cannot be deleted.

In a class record, teachers can open Grading configuration and set up midterm and final periods and components with weights. On the score sheet, use **+ Add activity** within a component and enter its name and positive maximum score. The activity is added for every enrolled student, even if none are enrolled yet. Weights and maxima support up to six decimal places. New activities include both the score and maximum in totals and disallow negative scores. Edit an activity in Grading configuration to adjust these settings for workbook-specific exceptions. An empty component or one without an included maximum cannot produce a grade. Missing scores remain INC, including for activities excluded from a total. Component weights are displayed but are not automatically forced to total 100%. Configuration is isolated per class; reusable shared templates are not yet available.

Open the class record's Score sheet and select an enrolled student to enter scores one student at a time. Values save automatically, or can be saved using the button without JavaScript. Pending changes are saved before switching students or adding an activity; fix invalid scores or retry failed saves before proceeding. A blank is missing, while zero is a score. The server validates each score and calculates raw totals, weighted totals, period grades, and overall grades from current configuration; displayed values are rounded to six decimal places, but remarks use the unrounded grade. Incomplete configuration is shown as "Not configured". Configuration changes affect calculated grades. The score change history records the user, time, and previous and new values. Activities, components, and enrollments with score history cannot be deleted, even after a score is cleared. A maximum cannot be lowered below a saved score, and negative scores must be changed before negative scores can be disallowed.

Run the relevant tests with:

```shell
php artisan test tests\Feature\StudentScoreTest.php tests\Feature\GradingConfigurationTest.php tests\Feature\ClassRecordTest.php tests\Feature\StudentManagementTest.php tests\Feature\StudentImportTest.php tests\Feature\AcademicCatalogTest.php tests\Feature\TeacherManagementTest.php tests\Feature\PromoteAdministratorTest.php tests\Feature\Auth\RegistrationTest.php tests\Unit\GradingCalculatorTest.php
```

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
