<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $subject }}</title></head>
<body style="margin:0;background:#f3f7f4;font-family:Arial,Helvetica,sans-serif;color:#173321;">
    <div style="max-width:620px;margin:0 auto;padding:36px 18px;">
        <div style="overflow:hidden;border:1px solid #dcebe0;border-radius:20px;background:#ffffff;box-shadow:0 12px 30px rgba(31,93,52,.08);">
            <div style="padding:28px 32px;background:linear-gradient(135deg,#14532d,#2f855a);color:#ffffff;">
                <div style="font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase;opacity:.86;">SILAPMA</div>
                <h1 style="margin:12px 0 0;font-size:25px;line-height:1.3;">{{ $heading }}</h1>
            </div>
            <div style="padding:32px;">
                <p style="margin:0;font-size:16px;line-height:1.7;">Halo {{ $recipientName }},</p>
                <p style="font-size:15px;line-height:1.75;color:#53665a;">{{ $intro }}</p>
                <div style="margin:26px 0;padding:22px;border:1px solid #cde5d3;border-radius:16px;background:#f0faf2;text-align:center;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:1.5px;color:#36734a;text-transform:uppercase;">Kode OTP Anda</div>
                    <div style="margin-top:8px;font-size:36px;font-weight:800;letter-spacing:10px;color:#14532d;">{{ $otp }}</div>
                    <div style="margin-top:8px;font-size:12px;color:#6b7f70;">Berlaku selama {{ $expiresIn }} menit</div>
                </div>
                <p style="font-size:13px;line-height:1.7;color:#718176;">Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini dan segera hubungi pengelola SILAPMA.</p>
                <div style="margin-top:26px;padding-top:20px;border-top:1px solid #e7eee9;font-size:13px;line-height:1.7;color:#718176;">Salam,<br><strong style="color:#295d3b;">Tim SILAPMA</strong></div>
            </div>
        </div>
        <p style="margin:18px 0 0;text-align:center;font-size:12px;color:#91a095;">Email otomatis, mohon tidak membalas pesan ini.</p>
    </div>
</body>
</html>
