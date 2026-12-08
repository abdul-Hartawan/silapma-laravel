<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:24px 16px;background-color:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#1f2937;line-height:1.6;">
    <div style="max-width:520px;margin:0 auto;border:1px solid #e5e7eb;border-top:4px solid #1a6b3c;border-radius:8px;padding:24px;">
        <p style="margin:0 0 16px;font-size:13px;font-weight:bold;color:#1a6b3c;">
            SILAPMA - Sistem Informasi UIN Sumatera Utara
        </p>

        <p style="margin:0 0 12px;font-size:15px;color:#111827;">
            Halo {{ $recipientName }},
        </p>

        <p style="margin:0 0 20px;font-size:14px;color:#374151;">
            {{ $intro }}
        </p>

        <div style="margin:0 0 20px;padding:16px;background-color:#f8faf9;border:1px solid #d1e7dd;border-radius:6px;text-align:center;">
            <div style="font-size:12px;color:#4b5563;margin-bottom:6px;">
                Kode verifikasi Anda
            </div>
            <div style="font-size:30px;font-weight:bold;letter-spacing:6px;color:#14532d;font-family:'Courier New',Courier,monospace;">
                {{ $otp }}
            </div>
            <div style="font-size:12px;color:#6b7280;margin-top:6px;">
                Berlaku selama {{ $expiresIn }} menit
            </div>
        </div>

        <p style="margin:0 0 16px;font-size:13px;color:#4b5563;">
            Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak merasa melakukan permintaan ini, silakan abaikan pesan ini.
        </p>

        <p style="margin:0;padding-top:14px;border-top:1px solid #f3f4f6;font-size:12px;color:#6b7280;">
            Salam,<br>
            Pengelola SILAPMA<br>
            Dikirim pada {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        </p>
    </div>
</body>
</html>