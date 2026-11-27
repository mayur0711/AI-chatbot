# Phase 04 — Knowledge Base & Document Ingestion

## Objective
Build a controlled knowledge management workflow for approved customer-facing content.

## Allowed knowledge
Services, customer support guidance, approved customer-facing policies, FAQs, project processes, approved case studies/portfolio, approved testimonials, approved pricing guidelines, official contact and booking information.

## Prohibited knowledge
Employee/team names or profiles, founders/directors/board names, leadership details, HR material, internal organizational structure, private meeting notes, internal financial/operational documents, credentials, server secrets, and any non-approved confidential information.

Do not rely on a prompt to hide sensitive content after ingestion. Prevent it from entering the AI-accessible corpus.

## Supported initial formats
PDF, DOCX, TXT, Markdown, and HTML extracted from explicitly approved pages. Validate extension, MIME type, size, and content. Reject executable and unsupported formats.

## Workflow
Draft → Extraction → Security Screening → Preview → Administrator Approval → Indexing → Active.

Rejected, pending, failed, or deactivated sources must not be searchable.

## Tasks
1. Build knowledge source list, details, filters, and status indicators.
2. Implement secure file upload to private storage.
3. Extract text from supported formats using maintained libraries.
4. Normalize and clean text; preserve source title and useful headings.
5. Generate preview for administrator review.
6. Add duplicate detection using checksums.
7. Add source categories and metadata.
8. Implement approval/rejection and audit trail.
9. Keep original file and extracted text locally for portability.
10. Implement deletion/deactivation workflow that also removes or disables corresponding indexed material.
11. Add tests using safe sample files and intentionally restricted test fixtures.

## Deliverables
- Knowledge management UI
- Upload/extraction pipeline
- Preview and approval workflow
- Local archive
- Security tests

## Acceptance criteria
- Only approved sources can be indexed.
- Private uploads are not web-accessible.
- Unsupported or oversized files are rejected safely.
- Rejected sources cannot be retrieved.
- Security screening limitations are documented; ambiguous content requires manual review.
