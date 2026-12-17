<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email</title>
    <style>
        @media only screen and (max-width: 480px) {
            .outer { padding: 12px 6px !important; }
            .content { padding: 26px 16px !important; }
            .digits { font-size: 32px !important; letter-spacing: 5px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f6f1eb;color:#30221e;font-family:Arial,Helvetica,sans-serif">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all">Use your one-time code to finish signing up for Seekhoza. It expires in 10 minutes.</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f6f1eb">
        <tr><td align="center" class="outer" style="padding:32px 12px">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" style="max-width:520px;border:1px solid #e5d8cc;border-radius:20px;border-collapse:separate">
                <tr><td bgcolor="#291c1d" style="padding:22px 28px;border-radius:19px 19px 0 0;border-bottom:4px solid #edaa75">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                        <tr>
                            <td width="52"><img src="{{ str_starts_with(config('app.url'), 'https://') ? rtrim(config('app.url'), '/').'/seekhoza.png' : 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('seekhoza.png'))) }}" alt="" width="52" height="52" style="display:block;border-radius:50%"></td>
                            <td style="padding-left:12px;font:bold 27px Georgia,serif;color:#fff5e9">seekhoza</td>
                        </tr>
                    </table>
                </td></tr>
                <tr><td class="content" align="center" style="padding:34px 34px 28px">
                    <h1 style="margin:0 0 12px;font:bold 29px/36px Georgia,serif;color:#291c1d">Verify your email</h1>
                    <p style="margin:0 0 22px;font-size:16px;line-height:24px;color:#574841">Enter this code on the Seekhoza signup page to finish creating your account.</p>
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" bgcolor="#fff3e6" style="border:1px solid #efceb1;border-radius:14px">
                        <tr><td align="center" style="padding:20px 4px">
                            <div style="font:bold 11px/16px Arial,sans-serif;letter-spacing:1.6px;color:#88451f">VERIFICATION CODE</div>
                            <div class="digits" dir="ltr" style="padding:6px 0 6px 8px;font:bold 40px/50px 'Courier New',monospace;letter-spacing:8px;color:#321d16;white-space:nowrap;user-select:all">{{ $code }}</div>
                            <div style="font-size:14px;line-height:21px;color:#644332">Expires in <strong>10 minutes</strong></div>
                        </td></tr>
                    </table>
                    <p style="margin:22px 0 0;font-size:14px;line-height:22px;color:#574841">Keep this code private. Seekhoza staff will never ask you to share it.</p>
                </td></tr>
                <tr><td align="center" style="border-top:1px solid #efe5dc;padding:18px 20px;font-size:13px;line-height:20px;color:#73625a">If you didn&rsquo;t request this code, you can ignore this email.</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
