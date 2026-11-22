<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SupabaseAdminAuth
{
    public function configured(): bool
    {
        return filled(config('services.supabase.service_role_key'));
    }

    public function createUser(string $email, string $password, string $fullName): Response
    {
        return $this->request()->post($this->endpoint('/admin/users'), [
            'email' => $email,
            'password' => $password,
            'email_confirm' => true,
            'user_metadata' => ['full_name' => $fullName],
        ]);
    }

    public function updateUser(string $id, array $attributes): Response
    {
        return $this->request()->put($this->endpoint('/admin/users/'.$id), $attributes);
    }

    private function request(): PendingRequest
    {
        $serviceRoleKey = config('services.supabase.service_role_key');

        if (! $serviceRoleKey) {
            throw new \LogicException('Supabase service-role key belum dikonfigurasi.');
        }

        return Http::acceptJson()
            ->withToken($serviceRoleKey)
            ->withHeaders(['apikey' => $serviceRoleKey])
            ->timeout(15);
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) config('services.supabase.url'), '/').'/auth/v1'.$path;
    }
}
