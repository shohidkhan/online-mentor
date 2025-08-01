@component('mail::message')
# New Report Submitted

**Type:** {{ $report->type }}

**Description:**
{{ $report->description }}

**Submitted By:** {{ $report->user->name }} ({{ $report->user->email }})

@endcomponent
