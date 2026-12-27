<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Inquiry — WellStay GetAway</title>
</head>
<body style="margin:0; padding:24px; background:#f8f7f4; font-family: Arial, Helvetica, sans-serif; color:#1c1917;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e7e5e4; border-radius:12px; overflow:hidden;">
        <tr>
            <td style="background:#171717; padding:20px 24px; color:#f5e6b3;">
                <div style="font-size:12px; letter-spacing:0.08em; text-transform:uppercase; opacity:0.85;">WellStay GetAway</div>
                <h1 style="margin:6px 0 0; font-size:20px; color:#ffffff;">
                    {{ $calendarBlock ? 'New Direct Booking & Inquiry' : 'New Property Inquiry' }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 16px; font-size:14px; color:#44403c;">
                    Hello Mary Ann, you received a new inquiry from the WellStay GetAway website.
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; background:#fafaf9; border:1px solid #e7e5e4; border-radius:8px; font-size:14px;">
                    <tr>
                        <td style="color:#78716c; width:140px; border-bottom:1px solid #e7e5e4;"><strong>Listing</strong></td>
                        <td style="border-bottom:1px solid #e7e5e4;"><strong>{{ $property->title }}</strong> ({{ $property->city }})</td>
                    </tr>
                    <tr>
                        <td style="color:#78716c; border-bottom:1px solid #e7e5e4;"><strong>Guest Name</strong></td>
                        <td style="border-bottom:1px solid #e7e5e4;">{{ $inquiry->name }}</td>
                    </tr>
                    <tr>
                        <td style="color:#78716c; border-bottom:1px solid #e7e5e4;"><strong>Email</strong></td>
                        <td style="border-bottom:1px solid #e7e5e4;">
                            <a href="mailto:{{ $inquiry->email }}" style="color:#9a7b2c;">{{ $inquiry->email }}</a>
                        </td>
                    </tr>
                    @if($inquiry->phone)
                        <tr>
                            <td style="color:#78716c; border-bottom:1px solid #e7e5e4;"><strong>Phone</strong></td>
                            <td style="border-bottom:1px solid #e7e5e4;">{{ $inquiry->phone }}</td>
                        </tr>
                    @endif
                    @if($inquiry->guests)
                        <tr>
                            <td style="color:#78716c; border-bottom:1px solid #e7e5e4;"><strong>Guests</strong></td>
                            <td style="border-bottom:1px solid #e7e5e4;">{{ $inquiry->guests }}</td>
                        </tr>
                    @endif
                    @if($inquiry->check_in && $inquiry->check_out)
                        <tr>
                            <td style="color:#78716c; border-bottom:1px solid #e7e5e4;"><strong>Dates</strong></td>
                            <td style="border-bottom:1px solid #e7e5e4;">
                                {{ $inquiry->check_in->format('M j, Y') }} &rarr; {{ $inquiry->check_out->format('M j, Y') }}
                                @if($calendarBlock)
                                    <span style="display:inline-block; margin-left:6px; padding:2px 8px; background:#dcfce7; color:#166534; border-radius:999px; font-size:12px; font-weight:bold;">Dates Blocked</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                </table>

                <div style="margin-top:18px;">
                    <div style="font-size:12px; text-transform:uppercase; letter-spacing:0.06em; color:#78716c; margin-bottom:6px;">
                        <strong>Guest Message</strong>
                    </div>
                    <div style="padding:14px; background:#fffdf7; border:1px solid #eadfb8; border-radius:8px; font-size:14px; line-height:1.6; white-space:pre-line;">{{ $inquiry->message }}</div>
                </div>

                <p style="margin:20px 0 0; font-size:12px; color:#78716c;">
                    Tip: You can reply directly to this email to respond to {{ $inquiry->name }} ({{ $inquiry->email }}).
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
