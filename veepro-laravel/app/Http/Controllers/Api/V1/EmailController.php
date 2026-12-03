<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailController
{
    public function testConnection()
    {
        try {
            $mailer = Mail::build($this->smtpConfig());
            $mailer->getSymfonyTransport()->start(); $mailer->getSymfonyTransport()->stop();
            return response()->json(['verified' => true]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'SMTP connection failed'], 503);
        }
    }

    public function sendTest(Request $request)
    {
        $data = $request->validate(['recipientEmail' => ['required', 'email'], 'subject' => ['nullable', 'string', 'max:255'], 'message' => ['nullable', 'string', 'max:10000']]);
        try {
            $settings = $this->smtpSettings(); $mailer = Mail::build($this->smtpConfig($settings));
            $mailer->raw($data['message'] ?? 'SMTP delivery is working.', function ($mail) use ($data, $settings): void { $mail->to($data['recipientEmail'])->subject($data['subject'] ?? 'VEEPRO SMTP test')->from((string) ($settings['smtpSenderEmail'] ?? config('mail.from.address')), (string) ($settings['smtpSenderName'] ?? config('mail.from.name'))); });
            return response()->json(['sent' => true]);
        } catch (\Throwable) {
            return response()->json(['message' => 'SMTP delivery failed'], 503);
        }
    }

    public function restoreTemplate(string $id)
    {
        $template = DB::table('EmailTemplate')->where('id', $id)->first(); abort_unless($template, 404);
        DB::table('EmailTemplate')->where('id', $id)->update(['subject' => $template->defaultSubject ?? $template->subject, 'htmlContent' => $template->defaultHtmlContent ?? $template->htmlContent, 'textContent' => $template->defaultTextContent ?? $template->textContent, 'updatedAt' => now()]);
        return response()->json(DB::table('EmailTemplate')->where('id', $id)->first());
    }

    public function previewTemplate(Request $request, string $id)
    {
        $template = DB::table('EmailTemplate')->where('id', $id)->first(); abort_unless($template, 404);
        $data = $request->validate(['subject' => ['nullable', 'string'], 'htmlContent' => ['nullable', 'string'], 'textContent' => ['nullable', 'string'], 'variables' => ['nullable', 'array']]);
        $variables = array_map(static fn ($value): string => (string) $value, $data['variables'] ?? []);
        $render = static fn (string $content): string => preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static fn (array $match): string => e($variables[$match[1]] ?? ''), $content) ?? $content;
        return response()->json(['subject' => $render((string) ($data['subject'] ?? $template->subject)), 'htmlContent' => $render((string) ($data['htmlContent'] ?? $template->htmlContent)), 'textContent' => $render((string) ($data['textContent'] ?? $template->textContent))]);
    }

    public function sendTemplateTest(Request $request, string $id)
    {
        $template = DB::table('EmailTemplate')->where('id', $id)->first(); abort_unless($template, 404);
        $data = $request->validate(['recipientEmail' => ['required', 'email'], 'variables' => ['nullable', 'array']]);
        $variables = array_map(static fn ($value): string => (string) $value, $data['variables'] ?? []);
        $render = static fn (string $content): string => preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static fn (array $match): string => $variables[$match[1]] ?? '', $content) ?? $content;
        $logId = (string) Str::uuid();
        try {
            $mailer = Mail::build($this->smtpConfig()); $mailer->html($render((string) $template->htmlContent), function ($message) use ($data, $render, $template): void { $message->to($data['recipientEmail'])->subject($render((string) $template->subject)); });
            DB::table('EmailDeliveryLog')->insert(['id' => $logId, 'templateId' => $id, 'recipient' => $data['recipientEmail'], 'status' => 'SENT', 'createdAt' => now()]);
            return response()->json(['sent' => true, 'logId' => $logId]);
        } catch (\Throwable) {
            DB::table('EmailDeliveryLog')->insert(['id' => $logId, 'templateId' => $id, 'recipient' => $data['recipientEmail'], 'status' => 'FAILED', 'error' => 'SMTP delivery failed', 'createdAt' => now()]);
            return response()->json(['message' => 'SMTP delivery failed'], 503);
        }
    }

    private function smtpConfig(?array $settings = null): array
    {
        $settings ??= $this->smtpSettings();
        $encryption = strtolower((string) ($settings['smtpEncryption'] ?? config('mail.mailers.smtp.scheme', 'tls')));
        return ['transport' => 'smtp', 'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp', 'host' => (string) ($settings['smtpHost'] ?? config('mail.mailers.smtp.host', '127.0.0.1')), 'port' => (int) ($settings['smtpPort'] ?? config('mail.mailers.smtp.port', 587)), 'username' => $settings['smtpUsername'] ?? config('mail.mailers.smtp.username'), 'password' => $this->decrypt((string) ($settings['smtpPassword'] ?? config('mail.mailers.smtp.password', ''))), 'timeout' => (int) ($settings['connectionTimeout'] ?? 10000) / 1000];
    }

    private function smtpSettings(): array
    {
        // Existing installations use the namespaced keys; the Laravel Blade
        // module writes the same settings as bare keys. Read both formats so
        // an administrator's saved SMTP configuration is actually applied.
        $bareKeys = ['smtpHost', 'smtpPort', 'smtpUsername', 'smtpPassword', 'smtpEncryption', 'smtpSenderEmail', 'smtpSenderName', 'connectionTimeout'];
        $rows = DB::table('GlobalSetting')
            ->where(function ($query) use ($bareKeys): void {
                $query->where('key', 'like', 'Email & SMTP.%')->orWhereIn('key', $bareKeys);
            })
            ->orderByRaw("CASE WHEN `key` LIKE 'Email & SMTP.%' THEN 0 ELSE 1 END")
            ->get(['key', 'value']);
        $values = [];
        foreach ($rows as $row) {
            $rawKey = (string) $row->key;
            $key = str_starts_with($rawKey, 'Email & SMTP.') ? substr($rawKey, strlen('Email & SMTP.')) : $rawKey;
            $decoded = json_decode((string) $row->value, true);
            if (! array_key_exists($key, $values)) {
                $values[$key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
            }
        }
        return $values;
    }

    private function decrypt(string $value): string
    {
        if ($value === '') return '';
        $secret = (string) config('services.veepro.proxy_credentials_key'); $parts = explode('.', $value);
        if ($secret === '' || count($parts) !== 3) return $value;
        [$iv, $tag, $ciphertext] = array_map('base64_decode', $parts); $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }
}
