<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class EskizSmsService
{
    protected string $baseUrl;
    protected string $email;
    protected string $password;
    protected ?string $from;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.eskiz.base_url', 'https://notify.eskiz.uz'), '/');
        $this->email = config('services.eskiz.email');
        $this->password = config('services.eskiz.password');
        $this->from = config('services.eskiz.from');
    }

    public function send(string $phone, string $message): array
    {
        $token = $this->getToken();

        $payload = [
            'mobile_phone' => $this->formatPhone($phone),
            'message' => $message,
        ];

        if ($this->from) {
            $payload['from'] = $this->from;
        }

        $response = Http::withToken($token)
            ->post($this->baseUrl . '/api/message/sms/send', $payload);

        if ($response->status() === 401) {
            // Token expired, refresh and retry once
            $token = $this->refreshToken();
            $response = Http::withToken($token)
                ->post($this->baseUrl . '/api/message/sms/send', $payload);
        }

        if (! $response->successful()) {
            throw new Exception($response->json('message') ?? 'Eskiz SMS yuborishda xatolik yuz berdi');
        }

        return $response->json();
    }

    protected function getToken(): string
    {
        return Cache::remember('eskiz_token', now()->addHours(18), function () {
            return $this->refreshToken();
        });
    }

    protected function refreshToken(): string
    {
        if (! $this->email || ! $this->password) {
            throw new Exception('Eskiz SMS maʼlumotlari sozlanmagan.');
        }

        $response = Http::post($this->baseUrl . '/api/auth/login', [
            'email' => $this->email,
            'password' => $this->password,
        ]);

        if (! $response->successful()) {
            throw new Exception('Eskiz bilan autentifikatsiya qilishda xatolik yuz berdi.');
        }

        $token = $response->json('data.token') ?? $response->json('data.access_token');

        if (! $token) {
            throw new Exception('Eskiz tokeni olinmadi.');
        }

        Cache::put('eskiz_token', $token, now()->addHours(18));

        return $token;
    }

    protected function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '998')) {
            return $digits;
        }

        if (strlen($digits) === 9) {
            return '998' . $digits;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '998')) {
            return $digits;
        }

        throw new Exception('Telefon raqami notoʻgʻri formatda: ' . $phone);
    }
}

