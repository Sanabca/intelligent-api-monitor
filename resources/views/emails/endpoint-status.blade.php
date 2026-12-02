<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color: #f8fafc; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 570px; margin: 0 auto;">
                    <!-- Header with Pulse Logo -->
                    <tr>
                        <td align="center" style="padding-bottom: 24px;">
                            <a href="{{ config('app.url') }}" style="display: inline-block; padding: 10px 18px; border-radius: 12px; background-color: #0f172a; border: 1px solid #1e293b; text-decoration: none;">
                                <table cellpadding="0" cellspacing="0" role="presentation">
                                    <tr>
                                        <td style="vertical-align: middle; padding-right: 10px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#818cf8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display: block;">
                                                <path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/>
                                            </svg>
                                        </td>
                                        <td style="vertical-align: middle; font-size: 18px; font-weight: 600; color: #ffffff; letter-spacing: -0.01em;">
                                            PulseAI Monitor
                                        </td>
                                    </tr>
                                </table>
                            </a>
                        </td>
                    </tr>

                    <!-- Card Body -->
                    <tr>
                        <td style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px;">
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; {{ $status === 'down' ? 'background-color: #fef2f2; color: #dc2626; border: 1px solid #fecaca;' : 'background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;' }}">
                                {{ $status === 'down' ? 'Down' : 'Recovered' }} &middot; Incident #{{ $incident->id }}
                            </span>

                            <h1 style="margin: 16px 0 12px; font-size: 20px; font-weight: 700; color: #0f172a;">
                                {{ $heading }}
                            </h1>

                            <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6; color: #475569;">
                                {{ $summary }}
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="font-size: 14px; line-height: 1.6;">
                                            <tr>
                                                <td style="padding: 4px 0; color: #64748b; width: 155px; vertical-align: top;">Endpoint</td>
                                                <td style="padding: 4px 0; color: #0f172a; font-weight: 600;">{{ $endpoint->name }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 4px 0; color: #64748b; vertical-align: top;">URL</td>
                                                <td style="padding: 4px 0; color: #4f46e5; word-break: break-all;">{{ $endpoint->url }}</td>
                                            </tr>
                                            @if ($status === 'down')
                                                <tr>
                                                    <td style="padding: 4px 0; color: #64748b; vertical-align: top;">Consecutive failures</td>
                                                    <td style="padding: 4px 0; color: #0f172a;">{{ $incident->consecutive_failures }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 4px 0; color: #64748b; vertical-align: top;">Error</td>
                                                    <td style="padding: 4px 0; color: #dc2626;">{{ $incident->error_summary ?? 'Unknown error' }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 4px 0; color: #64748b; vertical-align: top;">Detected at</td>
                                                    <td style="padding: 4px 0; color: #0f172a;">{{ $incident->opened_at?->toDayDateTimeString() }}</td>
                                                </tr>
                                            @else
                                                <tr>
                                                    <td style="padding: 4px 0; color: #64748b; vertical-align: top;">Outage duration</td>
                                                    <td style="padding: 4px 0; color: #0f172a;">{{ $duration }}</td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 4px 0; color: #64748b; vertical-align: top;">Resolved at</td>
                                                    <td style="padding: 4px 0; color: #0f172a;">{{ $incident->resolved_at?->toDayDateTimeString() }}</td>
                                                </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding-top: 20px; font-size: 12px; color: #94a3b8;">
                            &copy; {{ date('Y') }} PulseAI Monitor. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
