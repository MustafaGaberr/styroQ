<!doctype html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6;">
    @if($isAr)
        <p>مرحباً،</p>
        <p>تم تقديم طلب لتغيير البريد الإلكتروني لحسابك في <strong>StyroQ</strong> إلى <strong>{{ $newEmail }}</strong>.</p>
        <p>لن يتم تفعيل التغيير إلا بعد تأكيد ملكية البريد الجديد. إذا لم تقم بهذا الطلب، نرجو إلغاءه من صفحة حسابك وتأمين حسابك فوراً.</p>
    @else
        <p>Hello,</p>
        <p>A request was submitted to change your <strong>StyroQ</strong> account email address to <strong>{{ $newEmail }}</strong>.</p>
        <p>Your email will not change until ownership of the new address is verified. If you did not make this request, please cancel it from your account page and secure your account immediately.</p>
    @endif
</body>
</html>
