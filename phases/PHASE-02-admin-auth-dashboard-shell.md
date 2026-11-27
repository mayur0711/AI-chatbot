# Phase 02 — Admin Authentication & Dashboard Shell

## Objective
Build a secure admin sign-in and responsive dashboard foundation.

## UI direction
Premium, restrained SaaS interface: light background, charcoal typography, subtle borders, consistent spacing, accessible controls, responsive sidebar. Avoid excessive gradients and animation.

## Navigation
- Overview
- Conversations
- Leads
- Knowledge Base
- Website Crawler
- Chatbot Settings
- Analytics
- Integrations
- Security
- Admin Users
- Activity Logs

## Tasks
1. Implement secure admin authentication using a maintained Laravel-compatible approach.
2. Implement roles: Super Administrator and Administrator.
3. Implement policies/gates and middleware for every privileged action.
4. Build responsive sidebar, top bar, page layout, breadcrumbs, profile menu, and logout.
5. Build dashboard overview shell with clearly marked empty states; do not fabricate metrics.
6. Add login throttling, secure session settings, CSRF protection, and password reset only if mail is configured.
7. Record privileged admin actions in an audit log.

## Deliverables
- Working login/logout
- Role/permission foundation
- Responsive dashboard shell
- Empty-state dashboard
- Tests and phase report

## Acceptance criteria
- Anonymous users cannot access admin pages.
- Administrators cannot perform Super Administrator-only actions.
- Session and CSRF protections are enabled.
- Dashboard does not show fake production analytics.
