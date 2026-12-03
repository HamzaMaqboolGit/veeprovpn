<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailController
{
    public function testConnection()
    {
        if (config('mail.default') !== 'smtp') return response()->json(['message' => 'MAIL_MAILER must be smtp for a connection test'], 503);
        try {
            app('mailer')->getSymfonyTransport()->start();
            app('mailer')->getSymfonyTransport()->stop();
            return response()->json(['verified' => true]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'SMTP connection failed'], 503);
        }
    }

    public function sendTest(Request $request)
    {
        $data = $request->validate(['recipientEmail' => ['required', 'email'], 'subject' => ['nullable', 'string', 'max:255'], 'message' => ['nullable', 'string', 'max:10000']]);
        try {
            Mail::raw($data['message'] ?? 'SMTP delivery is working.', function ($mail) use ($data): void { $mail->to($data['recipientEmail'])->subject($data['subject'] ?? 'VEEPRO SMTP test'); });
            return response()->json(['sent' => true]);
        } catch (\Throwable) {
            return response()->json(['message' => 'SMTP delivery failed'], 503);
        }
    }
}
