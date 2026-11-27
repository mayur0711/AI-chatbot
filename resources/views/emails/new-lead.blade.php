A new project enquiry was submitted via The Vision Tech AI Assistant.

Name: {{ $lead->name }}
Email: {{ $lead->email }}
Phone: {{ $lead->phone ?? 'N/A' }}
Business: {{ $lead->business_name ?? 'N/A' }}
Website: {{ $lead->website_url ?? 'N/A' }}
Interested Service: {{ $lead->interested_service }}
Budget: {{ $lead->budget_range ?? 'N/A' }}
Timeline: {{ $lead->expected_timeline ?? 'N/A' }}

Requirements:
{{ $lead->requirements }}

Consent Version: {{ $lead->consent_version }} (Accepted at {{ $lead->consented_at?->toIso8601String() }})
