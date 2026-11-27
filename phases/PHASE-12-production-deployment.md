# Phase 12 — Production Deployment

## Objective
Deploy the standalone application safely and integrate the widget into the existing PHP website.

## Tasks
1. Confirm EC2 capacity and operating system from Phase 00.
2. Configure production runtime and web server.
3. Configure separate virtual hosts/subdomains as approved:
   - chatadmin.thevisiontech.com
   - chatapi.thevisiontech.com
   - chatwidget.thevisiontech.com
4. Configure DNS only with explicit approval.
5. Configure HTTPS certificates.
6. Configure PHP-FPM and database access.
7. Configure production environment variables/secrets.
8. Configure queue workers and process supervision.
9. Configure Laravel Scheduler via cron.
10. Configure private document storage and permissions.
11. Configure backups and test restoration.
12. Configure log rotation and monitoring.
13. Deploy admin, API, and widget assets.
14. Configure CORS and allowed website origins.
15. Add the embed script to a staging page first.
16. Verify production integration and rollback procedure.

## Security
- No secrets in Git or browser.
- Admin application protected.
- Database not publicly exposed.
- Least-privilege file and database permissions.
- HTTPS enforced.
- Backups protected.
- Error pages do not leak stack traces.
- Rate limiting enabled.

## Acceptance criteria
- Production health checks pass.
- Admin login and permissions work.
- Widget works on the live website.
- AI only accesses approved knowledge.
- Queue and scheduled tasks run.
- Backup restoration is tested.
- Rollback steps are documented.
