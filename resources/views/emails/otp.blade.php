<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f7f5;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background-color:#ffffff;border:1px solid #d9e6dd;border-radius:12px;">
                    <tr>
                        <td style="background-color:#1a6b3c;padding:22px 28px;border-radius:12px 12px 0 0;color:#ffffff;">
                            <div style="font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;color:#d8f3e3;">
                                SILAPMA &bull; UIN Sumatera Utara
                            </div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;font-weight:bold;color:#ffffff;">
                                {{ $heading }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#111827;">
                                Halo <strong>{{ $recipientName }}</strong>,
                            </p>
                            <p style="margin:0 0 22px;font-size:14px;line-height:1.7;color:#4b5563;">
                                {{ $intro }}
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f0f9f3;border:1px solid #c6e2cf;border-radius:10px;margin-bottom:22px;">
                                <tr>
                                    <td align="center" style="padding:20px 16px;">
                                        <div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#1a6b3c;">
                                            Kode Verifikasi Anda
                                        </div>
                                        <div style="margin:10px 0 8px;font-size:34px;font-weight:bold;letter-spacing:8px;color:#14532d;font-family:'Courier New',Courier,monospace;">
                                            {{ $otp }}
                                        </div>
                                        <div style="font-size:12px;color:#4b6355;">
                                            Berlaku selama {{ $expiresIn }} menit
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 16px;font-size:13px;line-height:1.65;color:#4b5563;">
                                Demi keamanan akun Anda, jangan berikan kode ini kepada siapa pun. Jika Anda tidak merasa meminta kode ini, silakan abaikan email ini.
                            </p>

                            <p style="margin:0;padding-top:16px;border-top:1px solid #e5ece7;font-size:13px;line-height:1.65;color:#4b5563;">
                                Hormat kami,<br>
                                <strong style="color:#1a6b3c;">Tim Pengelola SILAPMA</strong><br>
                                Program Studi Sistem Informasi, Fakultas Sains dan Teknologi<br>
                                Universitas Islam Negeri Sumatera Utara
                            </p>
                        </td>
                    </tr>
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">
                    <tr>
                        <td align="center" style="padding:14px 10px 0;font-size:11px;line-height:1.5;color:#6b7280;">
                            Pesan ini dikirim oleh sistem layanan SILAPMA pada {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>