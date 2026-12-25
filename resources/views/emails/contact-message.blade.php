<!DOCTYPE html>
<html lang="en">
<body style="margin: 0; padding: 24px; background: #f1f5f9; font-family: Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px;">
        <tr>
            <td style="padding: 20px 28px; background: #16213e; color: #ffffff; border-radius: 12px 12px 0 0; font-size: 18px; font-weight: bold;">
                New message from the BIMS website
            </td>
        </tr>
        <tr>
            <td style="padding: 24px 28px; font-size: 15px; line-height: 1.6;">
                <strong>Name:</strong> {{ $details['name'] }}<br>
                <strong>Email:</strong> {{ $details['email'] }}<br>
                <strong>Phone:</strong> {{ $details['phone'] }}<br>
                <strong>Subject:</strong> {{ $details['subject'] }}
                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 18px 0;">
                {!! nl2br(e($details['message'])) !!}
                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 18px 0;">
                <span style="font-size: 13px; color: #64748b;">Reply to this email to answer {{ $details['name'] }} directly.</span>
            </td>
        </tr>
    </table>
</body>
</html>
