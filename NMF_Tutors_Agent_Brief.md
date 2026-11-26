# NMF Tutors — Agent Build Brief

## 1. Project Overview

Build a custom **Learning Management Platform for NMF Tutors** in three phases.

The platform should be designed so that:

- Phase 1 delivers the core tutoring experience first.
- Phase 2 adds the public-facing website and content management.
- Phase 3 adds tutor discovery, learning resources, progress tracking, support, recordings, reporting, and platform maturity features.
- Each phase must remain usable on its own.
- Later phases must extend the existing architecture rather than replace or rebuild previous work.

---

## 2. Core Technology Stack

### Frontend
- **ReactJS**
- Used for all user-facing interfaces for:
  - Admins
  - Teachers
  - Students
  - Public website visitors

### Backend
- **Laravel / PHP**
- Responsible for:
  - Authentication
  - Authorization
  - Scheduling
  - Data storage
  - Business logic
  - APIs
  - Google Meet integration
  - Notifications
  - Role and permission management

### Deployment
- Deploy the application to a **VPS**
- Configure:
  - Domain pointing
  - Production environment
  - Backend
  - Frontend
  - Database
  - Secure environment variables
  - HTTPS/SSL where applicable

### External Services
- Google Meet
- Email delivery
- Google Workspace may be required for restricted or per-student Meet links.

---

# 3. Platform Roles

The system should support these primary roles:

1. **Admin**
2. **Teacher**
3. **Student**

Later phases should also support different levels of administrative access, such as:

- Super Admin
- Support Staff

Role-based access control must ensure users can only access the areas and actions permitted for their role.

---

# 4. Phase 1 — Core Tutoring Portal

**Budget: PKR 60,000**

Phase 1 must deliver a usable and deployed tutoring portal.

## 4.1 Admin Features

Admin users must be able to:

- Create teacher accounts
- Edit teacher accounts
- Deactivate teacher accounts
- Create student accounts
- Edit student accounts
- Deactivate student accounts
- Assign teachers to students
- Schedule classes

The admin dashboard should provide a clear way to manage teachers, students, assignments, and class schedules.

---

## 4.2 Teacher Portal

Teachers must have:

- Secure login
- Logout
- Forgot-password flow
- Dashboard
- Class timetable

Teachers should only be able to access their own relevant students and classes.

---

## 4.3 Student Portal

Students must have:

- Secure login
- Logout
- Forgot-password flow
- Dashboard
- Class timetable

Students should only be able to access their own classes and related information.

---

## 4.4 Class Scheduling

The system must support class scheduling.

A class/session should contain enough information to identify:

- Teacher
- Student
- Date
- Time
- Google Meet link
- Relevant class/session status where needed

The architecture should allow later phases to attach attendance, lesson history, feedback, assignments, and recordings to the same class/session.

---

## 4.5 Google Meet Integration

Each class must support a saved **Google Meet link**.

The Meet link should be available to the relevant teacher and student for that scheduled class.

Design the integration so it can later support more controlled/restricted Google Workspace-based links if required.

---

## 4.6 Notifications

Implement:

- Email notifications
- In-app notifications

Initial notification events include:

- Class scheduled
- Class reminder

The notification architecture should be reusable for later events.

---

## 4.7 Authentication and Security

Implement secure authentication APIs.

Requirements:

- Protect authenticated routes.
- Verify every authenticated request.
- Enforce role-based access.
- Prevent unauthorized access to dashboards.
- Prevent users from accessing another user's account or class data.
- Use secure password handling.
- Support forgot-password/reset-password flow.
- Use appropriate Laravel authentication and authorization practices.

---

## 4.8 Phase 1 Deployment

Phase 1 must be deployed and made usable in production.

Tasks include:

- VPS setup
- Backend deployment
- Frontend deployment
- Database setup
- Environment configuration
- Domain pointing
- Production build
- Go-live verification

---

# 5. Phase 2 — Public Website + CMS

**Budget: PKR 35,000**

Phase 2 extends the existing platform with a public website and editable content.

## 5.1 Public Website Pages

Create:

- Homepage
- About
- Curriculum / Subjects
- How It Works
- FAQs
- Contact / Support Form
- Policies
- Privacy Policy
- Terms & Conditions

---

## 5.2 Blog / Learning Resources

Create a blog or learning-resources section intended for SEO-driven content.

It should support:

- Blog post listing
- Individual article pages
- Titles
- Content
- Slugs
- Publish status
- Publish dates
- Basic SEO-friendly URLs

---

## 5.3 Content Management

Extend the admin panel so authorized administrators can edit website content without developer involvement.

Editable content should include:

- Website text
- FAQs
- Policies
- Blog posts

The CMS architecture should be flexible enough to support future content sections.

---

## 5.4 Role-Based Admin Permissions

Replace a flat admin-access model with role-based administrative permissions.

Example:

### Super Admin
- Full access

### Support Staff
- Limited operational access

Permissions should be implemented in a scalable way so additional admin roles can be added later.

---

# 6. Phase 3 — Growth + Platform Maturity

**Budget: PKR 45,000**

Phase 3 expands the system into a more complete tutoring and learning platform.

---

## 6.1 Teacher Self-Registration

Teachers should be able to register themselves.

Flow:

1. Teacher submits registration.
2. Account remains pending.
3. Admin reviews the application.
4. Admin approves or rejects it.
5. Approved teacher gains access to the teacher portal.

The registration form should be designed so tutor profile information can later appear in the public tutor showcase.

---

## 6.2 Public Tutor Showcase

Create public tutor profiles.

Tutor profiles should support:

- Name
- Subjects
- Qualifications
- Experience
- Availability

Students/public users should be able to:

- Browse tutors
- Filter tutors
- View tutor profiles
- Submit a request or enrollment request

The request should be available to administrators for further processing.

---

## 6.3 Resource Library

Create a learning resource library.

Resource types may include:

- Worksheets
- Notes
- Reference files

Resources should be manageable and associated with the appropriate students, teachers, classes, subjects, or other suitable entities.

---

## 6.4 Assignments

Implement assignments.

Assignments should support:

- File/resource upload
- Assignment instructions
- Deadlines
- Student submission where appropriate
- Feedback

The architecture should allow assignments to be connected to a teacher, student, subject, or class/session.

---

## 6.5 Attendance and Progress Tracking

Implement:

- Attendance tracking
- Lesson history
- Topic coverage
- Tutor feedback notes

The system should preserve historical records so progress can be reviewed over time.

---

## 6.6 Tutor Support Ticketing

Create an internal support ticket system between tutors and NMF administration.

Tutors must be able to raise support tickets.

Ticket statuses:

- Open
- In Progress
- Resolved

Each ticket must maintain a history log.

Suggested ticket data:

- Ticket ID
- Tutor
- Subject/title
- Description
- Status
- Created date
- Updated date
- Messages/history
- Admin actions

---

## 6.7 Class Recording Support

Allow a recording to be attached or saved against a class/session.

Recording support should be designed as metadata/reference storage unless a separate video-hosting requirement is later specified.

Possible fields:

- Recording URL
- Recording title
- Associated class/session
- Added by
- Date added

---

## 6.8 Reporting and Analytics

Implement advanced reports and dashboards.

Initial reporting areas:

- Attendance trends
- Tutor workload
- Engagement dashboards

Design reporting so additional metrics can be added later.

---

## 6.9 Audit Logs

Create audit logging for sensitive administrative actions.

Examples:

- User creation
- User deactivation
- Role changes
- Permission changes
- Teacher approval/rejection
- Important schedule changes
- Other sensitive admin operations

Audit records should contain enough information to identify:

- User who performed the action
- Action performed
- Target record
- Timestamp
- Relevant change details

---

# 7. Suggested Core Data Model

The exact database schema can be adjusted during implementation, but the architecture should account for these entities:

- Users
- Roles
- Permissions
- Teachers
- Students
- TeacherStudentAssignments
- Classes / Sessions
- GoogleMeetLinks
- Notifications
- WebsitePages
- FAQs
- BlogPosts
- TutorProfiles
- TutorApplications
- EnrollmentRequests
- Resources
- Assignments
- AssignmentSubmissions
- Attendance
- LessonHistory
- ProgressNotes
- SupportTickets
- SupportTicketMessages
- Recordings
- AuditLogs

Avoid duplicating user authentication data across teacher and student tables if a shared user model with role/profile relationships can handle the requirement cleanly.

---

# 8. Architecture Requirements

The codebase should be designed for future expansion.

## Backend

Use Laravel for:

- REST APIs
- Authentication
- Authorization
- Validation
- Database operations
- Notifications
- Business logic
- Integrations

Keep business logic out of controllers where possible.

Prefer:

- Services
- Policies
- Form Requests
- Resources / Transformers
- Jobs / Queues where useful

---

## Frontend

Use ReactJS for application interfaces.

Create:

- Reusable components
- Role-aware navigation
- Protected routes
- Form validation
- API service layer
- Reusable loading/error states

Keep admin, teacher, and student experiences clearly separated while sharing reusable components where appropriate.

---

# 9. API Principles

APIs should:

- Use authentication
- Validate input
- Return consistent JSON responses
- Use appropriate HTTP status codes
- Enforce permissions server-side
- Never trust role checks performed only on the frontend

Suggested route groups:

```text
/api/auth/*
/api/admin/*
/api/teacher/*
/api/student/*
/api/public/*
```

---

# 10. Functional Priorities

When implementing the project, use this order of priority:

1. Authentication and roles
2. User management
3. Teacher-student assignment
4. Scheduling
5. Teacher/student dashboards
6. Google Meet
7. Notifications
8. Production deployment
9. Public website
10. CMS
11. Admin permissions
12. Teacher registration
13. Tutor showcase
14. Resources and assignments
15. Attendance and progress
16. Support tickets
17. Recording support
18. Reporting
19. Audit logs

Do not start Phase 2 or Phase 3 features in a way that destabilizes Phase 1.

---

# 11. UI/UX Expectations

The system should have a clean and professional education-platform interface.

Prioritize:

- Simple navigation
- Clear dashboards
- Responsive layouts
- Mobile-friendly pages
- Easy-to-read timetables
- Straightforward forms
- Clear validation feedback
- Role-specific menus
- Consistent design system

Avoid unnecessary complexity.

---

# 12. Non-Functional Requirements

The platform should be:

- Secure
- Responsive
- Maintainable
- Modular
- Scalable for future features
- Easy to deploy
- Easy to extend

The implementation should avoid unnecessary dependency on ready-made plugins because the proposal specifies a purpose-built system.

---

# 13. Development Rules for the Agent

When working on this project:

1. Do not remove or rewrite working functionality unless necessary.
2. Extend the existing architecture instead of rebuilding completed phases.
3. Before making a major change, inspect the existing project structure.
4. Reuse existing components and APIs where appropriate.
5. Keep authentication and authorization enforced on the backend.
6. Never expose secrets or API credentials in frontend code.
7. Use migrations for database changes.
8. Maintain backward compatibility with already completed phases.
9. Add validation to all create/update actions.
10. Handle API errors gracefully on the frontend.
11. Keep role permissions explicit.
12. Make responsive behavior part of every UI implementation.
13. Do not invent business rules that are not specified in this brief.
14. If a requirement is ambiguous, preserve the simplest implementation that supports later expansion.

---

# 14. Commercial Scope

| Phase | Scope | Cost |
|---|---|---:|
| Phase 1 | Admin + Teacher + Student Portal, core deployment | PKR 60,000 |
| Phase 2 | Public Website + Content-Managed Admin | PKR 35,000 |
| Phase 3 | Growth + Platform Maturity | PKR 45,000 |
| **Total** | **All 3 phases** | **PKR 140,000** |

These are one-time development costs.

The following are separate recurring provider costs:

- VPS hosting
- Domain
- Google Workspace

---

# 15. Definition of Success

The project is successful when:

- Admins can manage tutors, students, assignments, and class schedules.
- Teachers and students can securely access their own dashboards and timetables.
- Scheduled classes provide the appropriate Google Meet access.
- Notifications work for important class events.
- Phase 1 is deployed and production-ready.
- The public website can later be managed without developer involvement.
- Tutor discovery, resources, assignments, progress tracking, support, recordings, and analytics can be added without rebuilding the original platform.
- Permissions and security remain enforced throughout all phases.

---

# 16. Important Scope Boundary

Only implement features explicitly described in this brief or subsequently requested by the project owner.

Do not automatically add:

- Payments
- Subscription billing
- Native mobile apps
- Live video hosting
- Automatic tutor matching
- AI tutoring
- Parent accounts
- Chat/messaging
- Exams/quizzes
- Certificates

These can be considered future enhancements, but they are not part of the current proposal unless separately approved.
