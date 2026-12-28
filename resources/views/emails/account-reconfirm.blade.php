<!doctype html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6;">
    @if($isAr)
        <p>مرحباً،</p>
        <p>تلقينا طلباً لتأكيد هويتك قبل إجراء تغيير أمني حساس في حسابك على <strong>StyroQ</strong>.</p>
        <p>اضغط على الرابط التالي لتأكيد هويتك (صالح لمدة 15 دقيقة ولسفرة واحدة فقط):</p>
        <p><a href="{{ $confirmationUrl }}" style="display:inline-block;padding:10px 18px;background:#00acee;color:#ffffff;text-decoration:none;border-radius:6px;">تأكيد الهوية</a></p>
        <p>إذا لم تطلب ذلك، يُرجى تجاهل هذه الرسالة وعدم مشاركة الرابط مع أي شخص.</p>
    @else
        <p>Hello,</p>
        <p>We received a request to confirm your identity before making a sensitive security change to your <strong>StyroQ</strong> account.</p>
        <p>Click the link below to confirm your identity (valid for 15 minutes, single use):</p>
        <p><a href="{{ $confirmationUrl }}" style="display:inline-block;padding:10px 18px;background:#00acee;color:#ffffff;text-decoration:none;border-radius:6px;">Confirm identity</a></p>
        <p>If you did not request this, please ignore this email and do not share this link.</p>
    @endif
</body>
</html>
