<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Official Report Card - {{ $result->report_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 13px; margin: 24px; }
        .header { border-bottom: 3px solid #4F46E5; padding-bottom: 12px; margin-bottom: 20px; }
        .inst-name { font-size: 20px; font-weight: bold; color: #4F46E5; }
        .doc-title { font-size: 15px; font-weight: bold; margin-top: 4px; color: #334155; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .grid td, .grid th { border: 1px solid #CBD5E1; padding: 8px 10px; text-align: left; }
        .grid th { background-color: #F1F5F9; font-weight: bold; }
        .badge-pass { color: #16A34A; font-weight: bold; }
        .badge-fail { color: #DC2626; font-weight: bold; }
        .footer { margin-top: 40px; border-top: 1px solid #CBD5E1; padding-top: 12px; font-size: 11px; color: #64748B; }
    </style>
</head>
<body>
    <div class="header">
        <div class="inst-name">{{ $result->institution->name }}</div>
        <div class="doc-title">OFFICIAL EXAMINATION REPORT CARD</div>
        <div>Report No: <strong>{{ $result->report_number }}</strong> | Published: {{ optional($result->published_at)->format('d M Y') }}</div>
    </div>

    <table class="grid">
        <tr>
            <th>Student Name</th><td>{{ $result->student->user->name }}</td>
            <th>Student Code</th><td>{{ $result->student->student_code }}</td>
        </tr>
        <tr>
            <th>Roll Number</th><td>{{ $result->student->roll_number ?? '—' }}</td>
            <th>Examination</th><td>{{ $result->exam->title }} ({{ $result->exam->code }})</td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <th>Total Marks</th>
            <th>Obtained Marks</th>
            <th>Percentage</th>
            <th>Grade</th>
            <th>Rank</th>
            <th>Status</th>
        </tr>
        <tr>
            <td>{{ $result->total_marks }}</td>
            <td>{{ $result->obtained_marks }}</td>
            <td>{{ $result->percentage }}%</td>
            <td>{{ $result->grade }}</td>
            <td>{{ $result->rank ?? '—' }}</td>
            <td class="{{ $result->pass_status === 'pass' ? 'badge-pass' : 'badge-fail' }}">{{ strtoupper($result->pass_status) }}</td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <th>Correct Answers</th><td>{{ $result->correct_count }}</td>
            <th>Incorrect Answers</th><td>{{ $result->incorrect_count }}</td>
            <th>Unanswered</th><td>{{ $result->unanswered_count }}</td>
            <th>Negative Marks</th><td>{{ $result->negative_marks }}</td>
        </tr>
    </table>

    <div class="footer">
        <div>Authorised Signatory: <strong>{{ $result->institution->settings->report_signatory_name ?? 'Controller of Examinations' }}</strong> ({{ $result->institution->settings->report_signatory_title ?? 'Examination Board' }})</div>
        <div style="margin-top:6px;">Verify authenticity online at: {{ $verifyUrl }}</div>
    </div>
</body>
</html>
