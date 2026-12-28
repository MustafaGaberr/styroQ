<!doctype html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6;">
    @if($isAr)
        <p>مرحباً،</p>
        <p>تلقينا طلباً لتغيير البريد الإلكتروني المرتبط بحسابك في <strong>StyroQ</strong> إلى <strong>{{ $newEmail }}</strong>.</p>
        <p>لتأكيد ملكيتك لهذا البريد وتفعيله، اضغط على الرابط التالي (صالح لمدة 30 دقيقة):</p>
        <p><a href="{{ $verificationUrl }}" style="display:inline-block;padding:10px 18px;background:#00acee;color:#ffffff;text-decoration:none;border-radius:6px;">تأكيد البريد الإلكتروني الجديد</a></p>
        <p>إذا لم تطلب هذا التغيير، يمكنك تجاهل هذه الرسالة وسيبقى بريدك الحالي كما هو.</p>
    @else
        <p>Hello,</p>
        <p>We received a request to change the email address associated with your <strong>StyroQ</strong> account to <strong>{{ $newEmail }}</strong>.</p>
        <p>To verify ownership and activate this email address, please click the link below (valid for 30 minutes):</p>
        <p><a href="{{ $verificationUrl }}" style="display:inline-block;padding:10px 18px;background:#00acee;color:#ffffff;text-decoration:none;border-radius:6px;">Confirm new email address</a></p>
        <p>If you did not request this change, you can safely ignore this email and your current address will remain unchanged.</p>
    @endif
</body>
</html>
