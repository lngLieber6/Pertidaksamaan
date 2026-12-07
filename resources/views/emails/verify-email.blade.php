<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email — Pertidaksamaan & Harga Mutlak</title>
</head>
<body style="margin:0;padding:0;background-color:#030712;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#e2e8f0;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#030712;background-image:radial-gradient(circle at 50% 0%, #0f1f45 0%, #030712 65%);padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#0a1122;border:1px solid #1e3a5f;border-radius:20px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,0.65);">
                    <!-- Top Luminous Accent Strip -->
                    <tr>
                        <td style="height:4px;background:linear-gradient(90deg,#06b6d4 0%,#3b82f6 50%,#8b5cf6 100%);font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- Header Emblem -->
                    <tr>
                        <td style="padding:28px 32px 16px 32px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td style="width:42px;height:42px;background:linear-gradient(135deg,#082f49 0%,#1e1b4b 100%);border:1px solid #38bdf8;border-radius:12px;text-align:center;vertical-align:middle;font-family:'Consolas','Courier New',monospace;font-size:16px;font-weight:800;color:#38bdf8;">
                                                    |V|
                                                </td>
                                                <td style="padding-left:12px;">
                                                    <div style="font-family:'Consolas','Courier New',monospace;font-size:10px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#38bdf8;">
                                                        MATH STUDIO HUD
                                                    </div>
                                                    <div style="font-size:16px;font-weight:800;color:#ffffff;margin-top:2px;">
                                                        Pertidaksamaan &amp; Harga Mutlak
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display:inline-block;padding:4px 10px;border-radius:999px;background-color:#082f49;border:1px solid #0284c7;font-family:'Consolas','Courier New',monospace;font-size:10px;font-weight:700;letter-spacing:1px;color:#7dd3fc;">
                                            VERIFIKASI
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Main Message -->
                    <tr>
                        <td style="padding:8px 32px 28px 32px;">
                            <div style="background-color:#070d1b;border:1px solid #1e293b;border-radius:16px;padding:24px;">
                                <h1 style="margin:0 0 12px 0;font-size:20px;font-weight:800;color:#f8fafc;letter-spacing:-0.3px;">
                                    Halo, {{ $user->name }}
                                </h1>
                                <p style="margin:0 0 16px 0;font-size:14px;line-height:1.65;color:#cbd5e1;">
                                    Terima kasih telah mendaftar menggunakan email <strong style="color:#38bdf8;">{{ $user->email }}</strong>. Klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan penyimpanan histori perhitungan secara pribadi.
                                </p>

                                <!-- CTA Button -->
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $verificationUrl }}" target="_blank" style="display:inline-block;padding:13px 28px;background:linear-gradient(135deg,#0891b2 0%,#4f46e5 100%);border:1px solid #38bdf8;border-radius:12px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;letter-spacing:0.3px;box-shadow:0 8px 24px rgba(56,189,248,0.25);">
                                                Verifikasi Alamat Email
                                            </a>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin:0 0 10px 0;font-size:12px;line-height:1.6;color:#94a3b8;">
                                    Tautan verifikasi ini berlaku selama <strong style="color:#e2e8f0;">60 menit</strong>. Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                                </p>

                                <div style="background-color:#030712;border:1px solid #1e293b;border-radius:10px;padding:12px;word-break:break-all;font-family:'Consolas','Courier New',monospace;font-size:11px;line-height:1.5;color:#38bdf8;">
                                    {{ $verificationUrl }}
                                </div>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:0 32px 24px 32px;border-top:1px solid #132038;">
                            <p style="margin:16px 0 0 0;font-size:11px;line-height:1.6;color:#64748b;text-align:center;">
                                Jika Anda tidak merasa membuat akun pada aplikasi <strong>Pertidaksamaan &amp; Harga Mutlak</strong>, Anda dapat mengabaikan email ini dengan aman.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
