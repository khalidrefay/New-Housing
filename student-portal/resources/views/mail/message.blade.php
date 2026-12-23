<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right;color:#1f2937">
<div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:28px">
    <p style="margin:0 0 20px;color:#64748b;font-size:13px">نظام السكن الجامعي</p>
    <h1 style="margin:0 0 16px;font-size:20px">{{ $title }}</h1>
    <p style="margin:0 0 12px;line-height:1.8">مرحباً {{ $name }}،</p>
    @foreach($lines as $line)
    <p style="margin:0 0 12px;line-height:1.8">{{ $line }}</p>
    @endforeach
    @isset($code)
    <p style="margin:20px 0;text-align:center;font-size:32px;font-weight:bold;letter-spacing:8px;direction:ltr">{{ $code }}</p>
    @endisset
    @isset($actionUrl)
    <p style="margin:24px 0 0"><a href="{{ $actionUrl }}" style="display:inline-block;background:#1e293b;color:#fff;text-decoration:none;padding:10px 22px;border-radius:8px">{{ $actionText }}</a></p>
    @endisset
</div>
</body>
</html>
