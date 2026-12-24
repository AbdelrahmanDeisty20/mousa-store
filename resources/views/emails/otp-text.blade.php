@php
    $isReset = str_contains($purpose, 'forgot_password');
    $displayName = trim($recipientName);
@endphp
{{ $projectName }}
========================================
{{ $displayName ? "أهلاً {$displayName}،" : 'أهلاً بك،' }}
{{ $isReset ? 'كود استعادة كلمة المرور:' : 'كود تفعيل الحساب:' }} {{ $otpCode }}
صالح لمدة {{ $expiresInMinutes }} دقائق.

{{ $displayName ? "Hello {$displayName}," : 'Hello,' }}
{{ $isReset ? 'Password Reset Code:' : 'Verification Code:' }} {{ $otpCode }}
Valid for {{ $expiresInMinutes }} minutes.
