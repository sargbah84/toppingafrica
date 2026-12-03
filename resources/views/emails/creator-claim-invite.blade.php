<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Your Profile</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="background-color: #000000; padding: 30px 40px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 24px; font-weight: 700;">Topping Africa</h1>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding: 40px;">
                            <h2 style="color: #111827; margin: 0 0 16px; font-size: 20px;">Hi {{ $recipientName ?? 'there' }},</h2>

                            @if($isReferral)
                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 16px;">
                                    Congratulations! You've been featured on <strong>Topping Africa</strong> — among thousands of other Top African Creators.
                                </p>

                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 16px;">
                                    Someone who knows you has invited you to claim your <strong>{{ $creator->name }}</strong> profile. By claiming it, you can update your bio, upload a photo, manage your social links, and track your page views.
                                </p>

                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 24px;">
                                    Click the button below to claim your profile and make it yours.
                                </p>
                            @elseif($isFeatured)
                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 16px;">
                                    We've published a profile of <strong>{{ $creator->name }}</strong> on <strong>Topping Africa</strong>, our directory of top African creators. You can <a href="{{ route('creators.show', $creator->slug) }}" style="color: #111827;">see it here</a>.
                                </p>

                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 24px;">
                                    If this is you, or you manage this creator, claim the profile for free to update the bio, upload a photo, manage social links and see page views.
                                </p>
                            @else
                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 16px;">
                                    You've requested to claim <strong>{{ $creator->name }}</strong> on Topping Africa.
                                </p>

                                <p style="color: #4b5563; font-size: 16px; line-height: 1.6; margin: 0 0 24px;">
                                    Claiming this profile lets you update the bio, upload a photo, manage social media links, and see your page metrics. Click the button below to continue.
                                </p>
                            @endif

                            {{-- CTA Button --}}
                            <table cellpadding="0" cellspacing="0" style="margin: 0 auto 24px;">
                                <tr>
                                    <td style="background-color: #000000; border-radius: 6px;">
                                        <a href="{{ $claimUrl }}" style="display: inline-block; padding: 14px 32px; color: #ffffff; text-decoration: none; font-size: 16px; font-weight: 600;">
                                            {{ $isReferral ? 'Claim My Profile' : 'Claim Your Profile' }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="color: #9ca3af; font-size: 14px; line-height: 1.5; margin: 0 0 8px;">
                                @if($isFeatured)
                                    This link expires in 48 hours. After that, you can request a new one from the profile page. We sent this because your address is listed as the contact for this creator. If that's wrong, you can safely ignore this email.
                                @else
                                    This link expires in 48 hours. If you didn't request this, you can safely ignore this email.
                                @endif
                            </p>

                            <p style="color: #9ca3af; font-size: 14px; line-height: 1.5; margin: 0;">
                                If the button doesn't work, copy and paste this URL into your browser:<br>
                                <a href="{{ $claimUrl }}" style="color: #111827; word-break: break-all;">{{ $claimUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color: #f9fafb; padding: 20px 40px; text-align: center; border-top: 1px solid #e5e7eb;">
                            <p style="color: #9ca3af; font-size: 13px; margin: 0;">
                                &copy; {{ date('Y') }} Topping Africa. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
