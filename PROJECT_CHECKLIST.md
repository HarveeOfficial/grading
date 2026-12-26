# Student Grading System Checklist

Status as of November 29, 2026. Checked items are implemented; unchecked items are remaining work. A checked item does not imply that its entire module is complete.

## 1. Project setup and database

- [x] Set up Laravel, PHP, MySQL, Blade, and Tailwind CSS.
- [x] Create and apply migrations for roles, academic catalogs, students, class records, and enrollments.
- [ ] Add the remaining normalized grading, score, and audit tables and their relationships.
- [ ] Document production configuration, backups, and deployment.

## 2. Authentication and roles

- [x] Implement authentication and administrator and teacher roles.
- [x] Require administrator approval for newly registered accounts.
- [x] Allow administrators to manage teacher accounts.
- [x] Restrict teachers to their own class records and enrolled students.
- [ ] Add optional student accounts and individual grade access, if required.
- [ ] Implement system settings for administrators.

## 3. Academic management

- [x] Manage academic years, semesters, courses, year levels, sections, and subjects.
- [x] Validate catalog data and protect referenced records from deletion.

## 4. Student management

- [x] Add, edit, archive, restore, search, and filter student profiles.
- [x] Assign one current section; derive course and year level from that section.
- [x] Import students from CSV or XLSX, optionally assigning a section to new students.
- [x] Skip and report duplicate student numbers and invalid import rows.
- [ ] Add teacher-managed student profile creation and editing without exposing the global student directory.

## 5. Class records and enrollment

- [x] Let teachers create class records for a subject, academic year, semester, and section.
- [x] Let administrators view class records system-wide.
- [x] Enroll students by number or enroll active students in the section.
- [x] Preserve enrollment when a student changes current section or is archived.
- [x] Allow teachers to remove enrollments from their own records.
- [ ] Add class-record editing and an appropriate deletion or archival workflow.
- [x] Add a one-student-at-a-time score sheet with assessment fields and grade summaries.

## 6. Grading templates and activities

- [x] Inspect the workbook's grading formulas and representative worksheet differences.
- [x] Store class-specific grading templates, periods, components, weights, and activities.
- [x] Allow different configurations for different subjects and class records.
- [x] Add activities from the score sheet and edit or delete them in grading configuration, with maximum scores and optional negative scores.
- [x] Configure independent raw-score and maximum inclusion for activities; support these flags in the standalone calculator.
- [x] Validate positive activity maximum scores and flag components with no included maximum.
- [ ] Integrate and verify all applicable workbook-specific formula dependencies and exceptions using persisted configurations.
- [ ] Add reusable templates across classes if needed.

## 7. Scores and grading

- [x] Implement a standalone server-side calculator for raw totals, weighted scores, period grades, overall grades, and remarks.
- [x] Treat missing scores as INC and avoid rounding intermediate results.
- [x] Test a workbook-derived example and grading threshold boundaries.
- [x] Persist scores and connect the calculator to class records and grading configurations.
- [x] Provide inline score entry, server-side validation, and missing-score highlighting.
- [x] Automatically recalculate grades after score or configuration changes.
- [x] Audit score changes, including the user, previous and new values, and time.
- [ ] Verify configured calculations against additional workbook structures and exceptions.

## 8. Reports, exports, and printing

- [x] Generate midterm, final-period, and overall class records.
- [x] Export reports to XLSX and PDF with values matching the application.
- [x] Export selected class records to an XLSX workbook with a worksheet per class.
- [] Provide printable class records with assessment columns, totals, and grades.

## 9. Dashboard and user experience

- [ ] Display students, subjects, sections, and class-record totals.
- [ ] Show recent activities, grade distribution, and passed/failed counts.
- [ ] Add Chart.js visualizations and Lucide icons where appropriate.
- [ ] Complete the responsive academic dashboard, sidebar, and large-class spreadsheet layout.
- [ ] Complete search, sorting, pagination, and accessible interactions across applicable modules.
- [ ] Replace the default Laravel welcome page with project-specific content.

## 10. Verification and deployment

- [x] Add automated tests for the calculator, authentication, academic catalogs, students, imports, class enrollment, grading configuration, persisted scores, and score audits.
- [x] Run the suite after the score-entry increment: 106 tests passed using SQLite.
- [ ] Add tests for reports, exports, and printing as those features are implemented.
- [ ] Verify authorization, CSRF protection, score validation, transactions, and audit trails across the completed grading workflows.
- [ ] Verify complete workflows, authorization, responsiveness, and production deployment against MySQL.

## 11. AI Integration (WIP)

- [] Implement AI-assisted grading suggestions based on historical data and grading patterns.
- [] Integrate AI for predictive analytics on student performance and risk assessment.
- [] Develop AI-driven insights for curriculum improvement and personalized learning paths.
- [] Ensure AI models are trained on anonymized data to maintain student privacy and comply with data protection regulations.
- [] Provide administrators and teachers with AI-generated reports and recommendations for student interventions.
- [] Continuously monitor and update AI models to improve accuracy and relevance of suggestions.
- [] Implement a feedback loop for teachers to provide input on AI suggestions, enhancing the system's learning capabilities.
- [] Ensure transparency in AI decision-making processes, allowing educators to understand how suggestions are generated.
- [] Conduct regular audits of AI performance and bias to ensure fairness and equity in grading and recommendations.
- [] Explore the integration of AI chatbots for real-time assistance and support for teachers and students within the grading system.
