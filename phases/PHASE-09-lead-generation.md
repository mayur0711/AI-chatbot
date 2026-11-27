# Phase 09 — Lead Generation & Enquiries

## Objective
Allow visitors to submit a project enquiry through a guided, consent-based flow.

## Suggested fields
- Name (required)
- Email (required)
- Phone (optional)
- Business name (optional)
- Existing website URL (optional)
- Interested service (required)
- Project requirements (required)
- Budget range (optional)
- Expected timeline (optional)
- Consent checkbox (required)

Only ask for information relevant to the enquiry. Never request passwords, payment card data, or unnecessary sensitive personal data.

## Flow
1. Detect buying intent or offer “Discuss a project”.
2. Ask relevant service-specific qualification questions.
3. Present a clear enquiry form.
4. Explain how submitted information will be used.
5. Require affirmative consent.
6. Validate and submit to backend.
7. Store lead and associate it with conversation.
8. Record consent text/version and timestamp.
9. Confirm success only after backend confirms persistence.
10. Offer approved contact or booking link if configured.

## Admin lead management
Display name, email, optional phone/business/site, service interest, requirements, optional budget/timeline, consent, status, source, and created date.

Statuses: New, Contacted, Qualified, Converted, Not interested, Closed.

Add filters, search, permission-controlled CSV export, and optional email notifications.

## Acceptance criteria
- Invalid data is rejected.
- Consent is recorded.
- Lead links to correct conversation.
- No false success confirmation.
- Only authorized admins can view/export lead details.
