# Phase 05 — Secure Website Crawler

## Objective
Crawl explicitly approved public website pages and prepare content for administrator review. Do not auto-index pages.

## Tasks
1. Support adding individual URLs and sitemap URLs.
2. Restrict crawling to administrator-approved domains and URL patterns.
3. Support include/exclude patterns and crawl depth/page limits.
4. Extract readable page content and remove navigation, footer repetition, scripts, and irrelevant markup.
5. Provide extracted-content preview and page approval.
6. Store crawl history, status, timestamps, and failure reasons.
7. Add manual and scheduled recrawl.
8. Detect changed and removed pages and synchronize their indexed state.
9. Respect robots.txt and applicable site crawling rules.
10. Run crawling in background jobs.

## Mandatory SSRF protections
- Allow only HTTP/HTTPS.
- Reject localhost, private, loopback, link-local, multicast, and reserved IP ranges.
- Block cloud metadata endpoints.
- Resolve DNS and validate every resolved address.
- Revalidate after redirects and prevent redirects to blocked addresses.
- Restrict redirect count, response size, content types, timeout, page count, and crawl depth.
- Do not execute page JavaScript.
- Prevent crawling outside the approved host.
- Defend against DNS rebinding where feasible.
- Log safe error details without exposing secrets.

## Initial exclusion policy
Do not crawl team, employee, leadership, board, founder, HR, internal, or other restricted-information pages. Use explicit URL exclusions and content review. If a page contains mixed or ambiguous information, reject it for manual curation.

## Deliverables
- Crawler management UI
- Secure crawler service
- Preview/approval flow
- Crawl history and scheduler
- SSRF security tests

## Acceptance criteria
- Private IP/metadata SSRF test cases are blocked.
- Only approved domains are crawled.
- No page is indexed without approval.
- Removed or rejected pages are no longer searchable after synchronization.
