<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Recaptcha
{
    /**
     * Pastikan token reCAPTCHA berasal dari widget yang valid dan diverifikasi
     * langsung oleh Google. Pemeriksaan ini harus dipanggil sebelum data atau
     * kredensial diproses.
     */
    public static function validate(Request $request, string $expectedAction): void
    {
        $request->validate([
            'g-recaptcha-response' => ['required', 'string'],
        ], [
            'g-recaptcha-response.required' => 'Verifikasi keamanan belum selesai. Silakan coba lagi.',
        ]);

        $secret = trim((string) config('services.recaptcha.secret_key'));
        if ($secret === '') {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Verifikasi CAPTCHA sedang tidak tersedia. Coba lagi sebentar.',
            ]);
        }

        try {
            $result = Http::asForm()
                ->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $secret,
                    'response' => (string) $request->input('g-recaptcha-response'),
                    'remoteip' => $request->ip(),
                ])
                ->json();
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Google CAPTCHA tidak dapat dihubungi. Coba lagi sebentar.',
            ]);
        }

        $score = is_array($result) && is_numeric($result['score'] ?? null)
            ? (float) $result['score']
            : -1;
        $minimumScore = (float) config('services.recaptcha.minimum_score', 0.5);
        $actionMatches = is_array($result)
            && hash_equals($expectedAction, (string) ($result['action'] ?? ''));
        $requestHost = strtolower(preg_replace('/^www\./', '', $request->getHost()));
        $captchaHost = strtolower(preg_replace('/^www\./', '', (string) ($result['hostname'] ?? '')));
        $hostMatches = $captchaHost !== '' && hash_equals($requestHost, $captchaHost);

        if (! is_array($result)
            || ($result['success'] ?? false) !== true
            || ! $actionMatches
            || ! $hostMatches
            || $score < $minimumScore) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'Verifikasi keamanan gagal atau sudah kedaluwarsa. Silakan coba kembali.',
            ]);
        }
    }
}
