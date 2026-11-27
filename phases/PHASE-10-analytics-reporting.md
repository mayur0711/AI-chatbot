# Phase 10 — Analytics & Reporting

## Objective
Provide useful operational reporting based on actual recorded data.

## Metrics
- Total conversations
- Conversations by day/week/month
- Active/open/resolved conversations
- Total leads
- Lead conversion rate (define denominator clearly)
- Service enquiry distribution
- Most common questions
- Unanswered/fallback questions
- Failed AI requests
- Average response time
- Feedback distribution
- Input/output token usage
- File Search calls
- Estimated API cost

## Tasks
1. Implement aggregate queries with appropriate indexes.
2. Build dashboard cards and charts.
3. Add date range filters.
4. Add service/status filters where useful.
5. Add CSV export with authorization and safe CSV handling.
6. Clearly distinguish estimated API cost from actual provider billing.
7. Avoid displaying fabricated data in empty states.

## Acceptance criteria
- Metrics reconcile with underlying records.
- Date filters work.
- Exports respect permissions.
- Cost calculations are documented and labelled estimates.
