<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verifikasi Email PetCare</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#0f766e,#0d9488);padding:24px 28px;color:#ffffff;">
                            <div style="font-size:20px;font-weight:800;letter-spacing:-0.3px;">PetCare</div>
                            <div style="font-size:12px;color:#ccfbf1;margin-top:2px;">Sistem Klinik Hewan &amp; Portal Pemilik Hewan</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px;font-size:20px;color:#0f172a;">Verifikasi Alamat Email Anda</h1>
                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                Halo <strong>{{ $user->name }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">
                                Silakan klik tombol di bawah ini untuk memverifikasi email Anda di <strong>PetCare</strong>. Setelah terverifikasi, Anda dapat menggunakan fitur <strong>Lupa Kata Sandi</strong> kapan saja jika lupa sandi login.
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 22px;">
                                <tr>
                                    <td style="border-radius:10px;background:#0d9488;">
                                        <a href="{{ $verificationUrl }}" style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
                                            Verifikasi Email Sekarang
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 10px;font-size:12px;line-height:1.5;color:#64748b;">
                                Tautan ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong>. Jika Anda tidak merasa mendaftar di PetCare, abaikan email ini.
                            </p>
                            <p style="margin:14px 0 0;font-size:11px;line-height:1.5;color:#94a3b8;word-break:break-all;">
                                Jika tombol tidak berfungsi, salin tautan ini ke browser Anda:<br>
                                <a href="{{ $verificationUrl }}" style="color:#0f766e;">{{ $verificationUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc;padding:16px 28px;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8;text-align:center;">
                            &copy; {{ date('Y') }} PetCare &bull; Email otomatis, mohon tidak membalas pesan ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
