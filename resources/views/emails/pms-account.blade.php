<!DOCTYPE html>
<html lang="en">
<body style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#1f2937;">
<p>Hello {{ $owner }},</p>
<p>The hotel management account of {{ $hotel }} is ready. Choose your password to sign in. The link works once and for a short time.</p>
<p><a href="{{ $link }}" style="display:inline-block;background:#0b6bcb;color:#fff;padding:10px 18px;border-radius:4px;text-decoration:none;">Choose password</a></p>
<p>If the link has expired, use "Forgot your password?" on the sign-in page with this e-mail address.</p>
<p style="font-size:13px;color:#6b7280;word-break:break-all;">{{ $link }}</p>
</body>
</html>
