# Phase 01 — Laravel Application Foundation

## Objective
Create a clean, maintainable Laravel application foundation without changing the existing custom PHP website.

## Tasks
1. Create or initialize the Laravel application in a dedicated repository/directory.
2. Use the Laravel version approved by Phase 00.
3. Configure `.env.example`; keep `.env` out of Git.
4. Configure MySQL connection and verify migrations.
5. Configure application timezone and store timestamps in UTC.
6. Configure logging, exception handling, storage, queues, and scheduler.
7. Configure private local storage for uploaded knowledge documents.
8. Configure mail only if required for enquiry notifications.
9. Add health-check endpoint that reveals no sensitive configuration.
10. Add code formatting/static analysis/test tooling appropriate to the selected Laravel version.
11. Create initial Git commit.

## Deliverables
- Working Laravel application
- `.env.example`
- README with local setup commands
- Initial migration/test setup
- Phase report

## Acceptance criteria
- Application boots successfully.
- Database connection and migrations work.
- Private storage is not publicly accessible.
- Queue can process a test job.
- No secrets or production credentials are committed.
- Existing website remains untouched.
