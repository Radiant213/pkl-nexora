<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('email-title', 'Jurnal PKL Diskominfo')</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#243042;-webkit-text-size-adjust:100%;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f4f7fa;padding:20px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:560px;background-color:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#0F2C59;padding:18px 22px;color:#ffffff;">
                            <div style="font-size:12px;opacity:0.82;letter-spacing:0.3px;">PKL Diskominfo Kabupaten Banyumas</div>
                            <div style="font-size:18px;font-weight:700;margin-top:2px;">@yield('email-header', 'Notifikasi Jurnal PKL')</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px;font-size:14px;line-height:1.6;color:#243042;">
                            @yield('email-body')
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:14px 22px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;text-align:center;">
                            Email otomatis dari sistem Presensi &amp; Logbook PKL Diskominfo Banyumas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
