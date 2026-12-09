# Scholara — School Management System

Scholara is a multi-tenant **School Management System** built on **Laravel 13 (PHP 8.4+)**, **Native HMVC Modular Monolith**, **Filament v4**, **Spatie Permission v6 (Teams = `school_id`)**, **PostgreSQL**, **Redis**, and **Pest v4**.

## Architecture

Modules live under `app/Modules/{Module}` and are controlled via `config/scholara.php` and booted automatically by `App\Providers\ModuleServiceProvider` (registered in `bootstrap/providers.php`).

### Enabled Modules
- **Core** (`app/Modules/Core`): Multi-tenancy (`TenantContext`, `SchoolScope`, `BelongsToSchool`, `SetSchoolContext`), `School`, `User`, `AcademicYear`, `SchoolService`, `AcademicYearService`, `AuthService`, and Filament v4 Core resources.
- **Admission** (`app/Modules/Admission`): Full student admission lifecycle, parent/student account provisioning, QR-coded PDF ID card generation, public application portal & API, and Filament v4 management resources.
- **Academics** (`app/Modules/Academics`): Terms, classes & arms (`SchoolClass`), subjects, teacher-subject assignments, clash-validated timetables, lesson plans with HOD/Admin approval & 14-week syllabus coverage, and FK linking of students to `classes`.
- **Attendance** (`app/Modules/Attendance`): Bulk & single student attendance, staff check-in/check-out, staff leave workflow, queued parent absence/lateness notifications (`NotifyParentJob` + `NotificationService` stub logging to `notifications_log`), chronic absentee reporting, and Sanctum-protected QR attendance scanning (`POST /api/v1/attendance/scan`).
- **Finance** (`app/Modules/Finance`): Integer-kobo fee structures, percentage/fixed discounts, non-destructive soft-deleted invoices & payments (no negative balances), Paystack HTTP integration with HMAC SHA-512 webhook (`POST /api/v1/finance/paystack/webhook`), DomPDF payment receipts, and expense tracking.
- **Exams** (`app/Modules/Exams`): Assessments (CA1/CA2/Exam/Practical), immutable score audit trail (`score_audits`), grading & tie-aware ranking, publish-locking, DomPDF Report Cards with attendance & psychomotor ratings, admin-confirmed promotion, and public PIN-based Result Checker (`GET /results/check`).
- **Communication** (`app/Modules/Communication`): Replaces Attendance's notification stub via `CommunicationInterface`, Termii HTTP SMS integration (mocked in testing), queued chunked `BulkSmsJob` (50/batch), threaded inbox messages, announcements, templates with placeholders, parent-teacher meetings, and Notification Bell API (`GET /api/v1/notifications`, `POST /api/v1/notifications/{id}/read`).
- **Portal** (`app/Modules/Portal`): Mobile-first Livewire v3 + Blade Parent & Student Portal styled with the Scholara Design System (`#1A1B4B` Indigo, `#E9B44C` Gold, `#F8F7FF` Background, Sora/Inter). Strict parent/child & tenant isolation, child switcher, attendance tracker, Paystack fee payments, published results & PDF report card downloads, announcements, threaded teacher messaging, and student weekly timetable.
- **HR** (`app/Modules/HR`): Staff profiles (`STF-{YEAR}-{RANDOM4}`), integer-kobo monthly payroll engine (Housing/Transport/Medical allowances, Tax/Pension deductions), immutable `payroll_audits`, DomPDF payslips, staff appraisals & teacher performance analytics, recruitment job postings, and public per-school Careers page (`GET /{school_slug}/careers`).
- **ELearning** (`app/Modules/ELearning`): Lessons (YouTube/PDF/Text/Link), assignments with late-submission detection & teacher grading, server-timed CBT quizzes with auto-grading & timeout auto-submission, formal `cbt_exams`, Filament v4 admin resources, and Livewire v3 Student Portal integration (`/portal/lessons`, `/portal/assignments`, `/portal/quizzes`).

---

## Admission Module Documentation

### Database Tables (all tenant-scoped with `school_id`)
- `applications` — Student admission applications with lifecycle statuses (`pending`, `invited_for_test`, `offered`, `accepted`, `enrolled`, `rejected`), entrance scores, notes, and uploaded document metadata.
- `students` — Enrolled student profiles with per-school unique `admission_no` (`SCH-{YEAR}-{RANDOM5}`), class/arm assignment, medical & emergency details, and generated ID card path.
- `documents` — Polymorphic documents (`morphs('documentable')`) for `Application` and `Student`.
- `parent_children` — Tenant-scoped pivot linking parent `User` accounts to `Student` records.

### Services
- `App\Modules\Admission\Services\AdmissionService`:
  - `submitApplication(array $data, array $uploadedFiles = []): Application`
  - `inviteForTest(Application $application): Application` / `bulkInviteForTest(...)`
  - `makeOffer(Application $application, float $score, string $notes = ''): Application`
  - `admit(Application $application): Student` (transactional: generates unique `admission_no`, creates/finds `parent` user, creates `student` user if age >= 13, creates `Student` + `parent_children` pivot, marks application `enrolled`, generates ID card PDF)
  - `reject(Application $application, string $reason): Application`
  - `withdraw(Student $student, string $reason): Student` (marks withdrawn, deactivates & soft-deletes student user login)
  - `transfer(Student $student, string $newClass, ?string $arm = null): Student`
  - `getStudentsByClass(string $classId)` / `searchStudents(string $query)`
- `App\Modules\Admission\Services\IDCardService`:
  - `generate(Student $student): string` — Generates front/back PDF ID card with embedded QR code (`admission_no` + `school_id`) saved to `storage/app/id-cards/{admission_no}.pdf`.

### Public Routes & API
- `GET /admissions/apply` — Public branded admission application form
- `POST /admissions/apply` — Submit public application
- `GET /admissions/status/{application}` — Check application status (verified by guardian phone + reference code)
- `POST /api/v1/admissions/apply` — Public JSON API for mobile/website applications

### Filament v4 Admin URLs
- Applications: `/admin/applications`
- Students: `/admin/students`
- Parents: `/admin/parents`
- Terms: `/admin/terms`
- Classes: `/admin/classes`
- Subjects: `/admin/subjects`
- Timetables: `/admin/timetables`
- Lesson Plans: `/admin/lesson-plans`
- Student Attendance: `/admin/attendances`
- Staff Attendance: `/admin/staff-attendances`
- Leaves: `/admin/leaves`
- Fee Structures: `/admin/fee-structures`
- Invoices: `/admin/invoices`
- Payments: `/admin/payments`
- Expenses: `/admin/expenses`
- Discounts: `/admin/discounts`
- Assessments: `/admin/assessments`
- Score Entry (Custom Page): `/admin/score-entry`
- Results: `/admin/results`
- Report Cards: `/admin/report-cards`
- Result Pins: `/admin/result-pins`
- Public Result Checker: `/results/check`
- Inbox (Messages): `/admin/messages`
- Announcements: `/admin/announcements`
- SMS & Message Logs: `/admin/sms-logs`
- Message Templates: `/admin/message-templates`
- Meetings: `/admin/meetings`
- Notification Bell API: `GET /api/v1/notifications`, `POST /api/v1/notifications/{id}/read`

### Parent & Student Portal URLs & Demo Credentials
- **Portal Login**: `/portal/login`
- **Dashboard**: `/portal/dashboard`
- **Pages**: `/portal/children`, `/portal/attendance`, `/portal/fees`, `/portal/results`, `/portal/timetable`, `/portal/assignments`, `/portal/announcements`, `/portal/messages`, `/portal/profile`
- **Demo Parent**: `parent1@scholara.test` / `password`
- **Demo Student**: `student1@scholara.test` / `password`

### HR & Payroll URLs
- **Staff Profiles**: `/admin/staff-profiles`
- **Payrolls**: `/admin/payrolls`
- **Appraisals**: `/admin/appraisals`
- **Job Postings**: `/admin/job-postings`
- **Job Applications**: `/admin/job-applications`
- **Public Careers Page**: `/{school_slug}/careers` (e.g. `/scholara-demo-academy/careers`)

### E-Learning & CBT URLs
- **Filament Admin**: `/admin/lessons`, `/admin/assignments`, `/admin/submissions`, `/admin/quizzes`, `/admin/questions`
- **Student/Parent Portal**: `/portal/lessons`, `/portal/assignments`, `/portal/quizzes`

### Running Migrations, Seeders & Tests
```bash
php artisan migrate:fresh --seed
php artisan test
```
