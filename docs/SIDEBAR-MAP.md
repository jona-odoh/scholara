# Scholara Sidebar Navigation Map (Filament v4 + Portal)

## Admin Panel Dropdown Groups (Ordered)

1. **Dashboard** (`/admin`)
2. **SaaS Platform** *(Super Admin ONLY — Policy-enforced)*
   - Plans (`/admin/saa-s-plans`)
   - Subscriptions (`/admin/saa-s-subscriptions`)
   - Invoices (`/admin/saa-s-invoices`)
   - Analytics (`/admin/saas-analytics`)
   - Tenant Export (Action on `/admin/schools`)
3. **School Setup / Core**
   - School Groups (`/admin/school-groups`)
   - Schools & Settings (`/admin/schools`)
   - Academic Years (`/admin/academic-years`)
   - Group Report (`/admin/group-report`)
4. **Administration**
   - Users (`/admin/users`)
   - Activity Log (`/admin/activity-logs`)
   - Feedback (`/admin/guardian-feedbacks`)
5. **Academics**
   - Classes (`/admin/classes`)
   - Sections / Arms (`/admin/sections`)
   - Subjects (`/admin/subjects`)
   - Terms (`/admin/terms`)
   - Timetables (`/admin/timetable-slots`, `/admin/timetable-grid-page`)
   - Lesson Plans (`/admin/lesson-plans`)
   - Live Classes (`/admin/live-classes`)
6. **Students & Admission**
   - Applications (`/admin/applications`)
   - Students (`/admin/students`)
   - Guardians / Parents (`/admin/parents`)
   - Disciplinary Records (`/admin/disciplinary-records`)
7. **Attendance**
   - Student Attendance (`/admin/attendances`)
   - Staff Attendance (`/admin/staff-attendances`)
   - Leave Applications (`/admin/leaves`)
8. **Assignments & E-Learning**
   - Lessons (`/admin/lessons`)
   - Assignments (`/admin/assignments`)
   - Submissions (`/admin/submissions`)
   - Quizzes & CBT (`/admin/quizzes`, `/admin/questions`)
9. **Cards & Certificates**
   - ID Cards (`/admin/id-cards`)
   - Scratch Cards (`/admin/scratch-cards`)
   - Certificates (`/admin/certificates`)
10. **Examinations**
    - Assessments (`/admin/assessments`)
    - Score Entry (`/admin/score-entry`)
    - Results (`/admin/results`)
    - Report Cards (`/admin/report-cards`)
    - Result PINs (`/admin/result-pins`)
    - Master Broadsheet & Merit List (`/admin/broadsheets`)
11. **Finance**
    - Discounts (`/admin/discounts`)
    - Fee Structures (`/admin/fee-structures`)
    - Invoices (`/admin/invoices`)
    - Payments (`/admin/payments`)
    - Expenses (`/admin/expenses`)
12. **Payroll & HR**
    - Staff Profiles (`/admin/staff-profiles`)
    - Payrolls (`/admin/payrolls`)
    - Appraisals (`/admin/appraisals`)
    - Job Postings & Applications (`/admin/job-postings`, `/admin/job-applications`)
13. **Library**
    - Books (`/admin/books`)
    - Book Loans (`/admin/book-loans`)
14. **Hostel**
    - Hostels (`/admin/hostels`)
    - Hostel Rooms (`/admin/hostel-rooms`)
    - Hostel Allocations (`/admin/hostel-allocations`)
15. **Transport**
    - Bus Routes (`/admin/bus-routes`)
    - Transport Subscriptions (`/admin/transport-subscriptions`)
16. **Front Office**
    - Visitors (`/admin/visitors`)
    - Complaints (`/admin/complaints`)
17. **Communication & Website CMS**
    - Messages (`/admin/messages`)
    - Announcements (`/admin/announcements`)
    - Events (`/admin/events`)
    - SMS Logs (`/admin/sms-logs`)
    - Message Templates (`/admin/message-templates`)
    - Meetings (`/admin/meetings`)
    - Galleries (`/admin/galleries`)
    - Frontend Pages (`/admin/frontend-pages`)
18. **Reports**
    - All 20 Reports Hub (`/admin/reports`)
19. **AI & Analytics**
    - AI Insights (`/admin/ai-insights`)
    - Scholara AI Chat (`/admin/ai-chat`)
20. **My Account**
    - 2FA Security (`/admin/my-account/2fa`)

---

## Role-Specific Views (9 Seeded Roles)

| Role | Access Surface | Visible Navigation |
|---|---|---|
| **Super Admin** | `/admin` | Full platform + SaaS Platform dropdown |
| **School Admin** | `/admin` | All school dropdowns (SaaS Platform hidden & blocked) |
| **Teacher** | `/admin` | Dashboard, Attendance, Score Entry / Marks, Assignments, Timetable, Messages, Leave |
| **Bursar** | `/admin` | Dashboard, Finance, Payroll, Scratch Cards, Reports |
| **Librarian** | `/admin` | Dashboard, Library (Books, Loans, Cards), Reports |
| **Receptionist** | `/admin` | Dashboard, Front Office (Visitors, Calls, Postal, Complaints) |
| **Staff** | `/admin` | Dashboard, Leave Applications, Messages, My Account |
| **Guardian / Parent** | `/portal` | Dashboard, My Children, Attendance, Fees & Payments, Results / Report Card, Messages, Feedback |
| **Student** | `/portal` | Dashboard, Timetable, Report Card, Assignments, Quizzes, Library, Fees (view-only), Messages |
