@php
    // Shared shell for every Pooja Go email: table layout + inline styles, because email apps
    // (Gmail, Outlook, Apple Mail, phone apps) ignore most modern CSS.
    $support = \App\Support\SupportContact::details();
    $home = url('/');
    $homeLabel = parse_url($home, PHP_URL_HOST) ?: 'poojago.com';
    $brand = 'Pooja Go';

    // The logo travels inside every email as an inline (CID) attachment, so mail apps show it without
    // fetching anything from the website. It lives outside public/ on purpose: nothing to upload or serve.
    // Without a message (Mailable::render() previews) it is inlined as a data URI instead.
    $logoPath = resource_path('images/email/logo-white.png');
    // If the file is ever missing, the band shows the name as text instead of failing the email.
    $logoSrc = ! is_file($logoPath) ? null : (isset($message) && $message instanceof \Illuminate\Mail\Message
        ? $message->embed($logoPath)
        : 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath)));
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', $brand)</title>
    <!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; }
        @media only screen and (max-width: 620px) {
            .pg-shell { width: 100% !important; }
            .pg-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .pg-hero { padding: 26px 20px 22px !important; }
            .pg-h1 { font-size: 23px !important; line-height: 30px !important; }
            .pg-stack { display: block !important; width: 100% !important; }
            .pg-stack td { display: block !important; width: auto !important; text-align: left !important; }
            .pg-stack .pg-label { padding-bottom: 0 !important; }
            .pg-stack .pg-value { padding-left: 18px !important; padding-top: 2px !important; border-top: 0 !important; }
            .pg-btn a { display: block !important; }
            .pg-code { font-size: 30px !important; letter-spacing: 8px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f5ede0; font-family:Arial, Helvetica, sans-serif; color:#3b2a22;">
    <!--text:skip-->
    <div style="display:none; font-size:1px; color:#f5ede0; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
        @yield('preheader')&#847; &zwnj; &nbsp; &#847; &zwnj; &nbsp; &#847; &zwnj; &nbsp; &#847; &zwnj; &nbsp;
    </div>
    <!--/text:skip-->

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f5ede0;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" class="pg-shell" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">

                    {{-- Brand band --}}
                    <tr>
                        <td align="center" bgcolor="#6a160e" style="background-color:#6a160e; background-image:linear-gradient(100deg, #2e0704 0%, #6a160e 50%, #2e0704 100%); border-radius:14px 14px 0 0; padding:22px 24px 18px;">
                            <!--text:skip-->
                            <a href="{{ $home }}" target="_blank" style="text-decoration:none;">
                                @if ($logoSrc)
                                <img src="{{ $logoSrc }}" width="190" height="64" alt="{{ $brand }} - Your Divine Pooja Partner" style="display:block; width:190px; max-width:190px; height:auto; color:#f8e3ad; font-family:Georgia, 'Times New Roman', serif; font-size:26px;">
                                @else
                                <span style="font-family:Georgia, 'Times New Roman', serif; font-size:28px; line-height:34px; color:#f8e3ad;">{{ $brand }}</span>
                                @endif
                            </a>
                            <!--/text:skip-->
                        </td>
                    </tr>
                    <tr>
                        <td height="3" bgcolor="#c8962e" style="height:3px; line-height:3px; font-size:3px; background-color:#c8962e; background-image:linear-gradient(90deg, #c8962e, #f8e3ad, #c8962e);">&nbsp;</td>
                    </tr>

                    {{-- Body card --}}
                    <tr>
                        <td bgcolor="#ffffff" style="background-color:#ffffff; border-radius:0 0 14px 14px; box-shadow:0 6px 24px rgba(74,13,8,0.08);">
                            @yield('content')

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="pg-pad" style="padding:8px 36px 30px; font-size:15px; line-height:24px; color:#3b2a22;">
                                        @hasSection('signoff')
                                            @yield('signoff')
                                        @else
                                            With blessings,<br>
                                            <strong style="color:#6a160e;">Team {{ $brand }}</strong>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" class="pg-pad" style="padding:24px 32px 8px; font-size:13px; line-height:21px; color:#7a6658;">
                            Need help? Write to
                            <a href="mailto:{{ $support['email'] }}" style="color:#6a160e; font-weight:bold; text-decoration:none;">{{ $support['email'] }}</a>
                            @if ($support['phone'] !== '')
                                or call <a href="tel:{{ preg_replace('/[^0-9+]/', '', $support['phone']) }}" style="color:#6a160e; font-weight:bold; text-decoration:none;">{{ $support['phone'] }}</a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:6px 24px 6px; font-size:13px; line-height:20px;">
                            <a href="{{ route('dashboard.index') }}" style="color:#6a160e; text-decoration:none;">My Account</a>
                            <span style="color:#c8962e;">&nbsp;&middot;&nbsp;</span>
                            <a href="{{ route('support.contact') }}" style="color:#6a160e; text-decoration:none;">Contact Us</a>
                            <span style="color:#c8962e;">&nbsp;&middot;&nbsp;</span>
                            <a href="{{ $home }}" style="color:#6a160e; text-decoration:none;">{{ $homeLabel }}</a>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" class="pg-pad" style="padding:10px 32px 4px; font-size:11px; line-height:17px; color:#9a8878;">
                            @hasSection('reason')
                                @yield('reason')
                            @else
                                You are receiving this email because of activity on your {{ $brand }} account.
                            @endif
                            <br>&copy; {{ now()->year }} {{ $brand }}. All rights reserved.
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
