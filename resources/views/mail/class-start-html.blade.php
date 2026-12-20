<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Your classes start soon</title></head>
<body style="margin:0;padding:24px;background:#f6f1eb;color:#30221e;font-family:Arial,Helvetica,sans-serif">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:520px;background:#fff;border:1px solid #e5d8cc;border-radius:16px;overflow:hidden">
                <tr><td style="padding:20px 26px;background:#291c1d;border-bottom:4px solid #edaa75">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>
                        <td><img src="{{ str_starts_with(config('app.url'), 'https://') ? rtrim(config('app.url'), '/').'/seekhoza.png' : 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('seekhoza.png'))) }}" alt="Seekhoza" width="48" height="48" style="display:block;border-radius:50%"></td>
                        <td style="padding-left:12px;font:bold 26px Georgia,serif;color:#fff5e9">seekhoza</td>
                    </tr></table>
                </td></tr>
                <tr><td style="padding:30px 28px">
                    <h1 style="margin:0 0 16px;font:bold 26px/34px Georgia,serif;color:#291c1d">Your classes start in one week</h1>
                    <p style="margin:0 0 24px;font-size:16px;line-height:25px;color:#574841">{{ $message }}</p>
                    <a href="{{ $dashboardUrl }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#8c4d32;color:#fff;text-decoration:none;font-weight:bold">Open student dashboard</a>
                </td></tr>
                <tr><td style="border-top:1px solid #efe5dc;padding:16px 24px;font-size:13px;line-height:20px;color:#73625a">You received this reminder because you have classes starting soon on Seekhoza.</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
