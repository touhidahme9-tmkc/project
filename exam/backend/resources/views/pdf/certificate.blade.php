<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Certificate - {{ $certificate->verification_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; margin: 0; padding: 36px; text-align: center; border: 12px solid #4F46E5; }
        .inst { font-size: 22px; font-weight: bold; color: #4F46E5; letter-spacing: 1px; }
        .heading { font-size: 34px; font-weight: bold; margin: 24px 0 10px; color: #0F172A; }
        .sub { font-size: 15px; color: #475569; }
        .recipient { font-size: 28px; font-weight: bold; margin: 22px 0; color: #0EA5E9; border-bottom: 2px solid #CBD5E1; display: inline-block; padding: 4px 28px; }
        .desc { font-size: 15px; margin: 16px auto; max-width: 650px; line-height: 1.6; }
        .meta { margin-top: 40px; font-size: 12px; color: #64748B; }
    </style>
</head>
<body>
    <div class="inst">{{ strtoupper($certificate->institution->name) }}</div>
    <div class="heading">CERTIFICATE OF {{ strtoupper($certificate->type) }}</div>
    <div class="sub">This certificate is proudly presented to</div>
    <div class="recipient">{{ $certificate->student->user->name }}</div>
    <div class="desc">
        for successfully completing <strong>{{ $certificate->title }}</strong>
        @if($certificate->exam)
            in <strong>{{ $certificate->exam->title }}</strong>
        @endif
        on {{ $certificate->issued_at->format('d F Y') }}.
    </div>
    <div class="meta">
        Verification Code: <strong>{{ $certificate->verification_code }}</strong> |
        Signatory: {{ $certificate->institution->settings->report_signatory_name ?? 'Controller of Examinations' }}
    </div>
</body>
</html>
