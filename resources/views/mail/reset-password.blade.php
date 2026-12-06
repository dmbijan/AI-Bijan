<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tetapkan semula kata laluan</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:32px 16px">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:12px;border:1px solid #e4e4e7;overflow:hidden">
                <tr>
                    <td style="padding:24px 28px;border-bottom:1px solid #e4e4e7">
                        <table role="presentation" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="width:36px;height:36px;background:#f59e0b;border-radius:9px;text-align:center;vertical-align:middle;font-weight:700;color:#18181b;font-size:18px">B</td>
                                <td style="padding-left:12px;font-weight:700;font-size:16px">AI Bijan</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px">
                        <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3">Tetapkan semula kata laluan anda</h1>
                        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#3f3f46">
                            Kami menerima permintaan untuk menetapkan semula kata laluan akaun AI Bijan anda.
                            Klik butang di bawah untuk memilih kata laluan baharu.
                        </p>
                        <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#3f3f46">
                            Pautan ini sah selama {{ $expireMinutes }} minit dan hanya boleh digunakan sekali.
                        </p>
                        <p style="margin:0 0 24px">
                            <a href="{{ $resetUrl }}" style="display:inline-block;background:#f59e0b;color:#18181b;text-decoration:none;font-weight:600;font-size:14px;padding:11px 22px;border-radius:8px">
                                Tetapkan kata laluan baharu
                            </a>
                        </p>
                        <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#71717a">
                            Jika butang tidak berfungsi, salin pautan ini ke pelayar anda:
                        </p>
                        <p style="margin:0 0 24px;font-size:13px;line-height:1.6;word-break:break-all">
                            <a href="{{ $resetUrl }}" style="color:#b45309">{{ $resetUrl }}</a>
                        </p>
                        <p style="margin:0;font-size:13px;line-height:1.6;color:#71717a">
                            Jika anda tidak membuat permintaan ini, abaikan e-mel ini. Kata laluan anda
                            tidak akan berubah selagi pautan di atas tidak digunakan.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:18px 28px;border-top:1px solid #e4e4e7;font-size:12px;color:#a1a1aa">
                        {{ $namaSyarikat }} — Every Business Deserves a Boardroom
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
