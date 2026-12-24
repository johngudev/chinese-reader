{{-- Styles are inline because many mail programs ignore style blocks. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to Let's Read Chinese</title>
</head>
<body style="margin:0; padding:0; background-color:#f7f3ec;">
    <div style="display:none; max-height:0; overflow:hidden;">Three steps to your first text.</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f7f3ec;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background-color:#ffffff; border:1px solid #e3dccd; border-radius:16px;">
                    <tr>
                        <td style="padding:36px 32px; font-family:Figtree,-apple-system,'Segoe UI',Helvetica,Arial,sans-serif; font-size:16px; line-height:1.6; color:#22201c;">

                            <p style="margin:0 0 24px; font-size:14px; font-weight:600; color:#9c2b20;"><span lang="zh-Hans">识字</span> · Let's Read Chinese</p>

                            <h1 style="margin:0 0 16px; font-size:26px; line-height:1.25; font-weight:700; color:#22201c;"><span lang="zh-Hans">欢迎！</span> Welcome!</h1>

                            <p style="margin:0 0 24px;">Thanks for joining. Let's Read Chinese writes short texts from the characters you already know, so you can practice reading at your own level.</p>

                            <p style="margin:0 0 12px; font-weight:600;">Here's how to start:</p>
                            <ol style="margin:0 0 28px; padding-left:22px;">
                                <li style="margin-bottom:8px;">Add the characters you know, or start from an HSK list.</li>
                                <li style="margin-bottom:8px;"><a href="{{ route('generate') }}" style="color:#9c2b20;">Get a new text</a> written from your list.</li>
                                <li>Tap any word to see its pinyin and meaning.</li>
                            </ol>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 28px;">
                                <tr>
                                    <td style="border-radius:999px; background-color:#c0392b;">
                                        <a href="{{ route('characters') }}" style="display:inline-block; padding:14px 30px; font-weight:600; color:#ffffff; text-decoration:none;">Add my characters</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 28px;">Want to read something right now? Try one of our <a href="{{ route('story-library.index') }}" style="color:#9c2b20;">illustrated stories</a>.</p>

                            <p style="margin:0; padding-top:20px; border-top:1px solid #e3dccd; font-size:13px; color:#5c554b;">You're getting this email because someone signed up at Let's Read Chinese with this address.</p>

                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
