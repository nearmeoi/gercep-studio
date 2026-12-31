<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->with(
                'info',
                'Login dengan Google segera hadir. Silakan masuk menggunakan Kode Karyawan.'
            );
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->with(
                'info',
                'Login dengan Google segera hadir. Silakan masuk menggunakan Kode Karyawan.'
            );
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google login failed during OAuth callback.', ['message' => $exception->getMessage()]);

            return redirect()->route('login')->with(
                'error',
                'Login Google gagal diproses. Silakan coba lagi atau gunakan Kode Karyawan.'
            );
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return redirect()->route('login')->with(
                'error',
                'Akun Google tidak membagikan alamat email yang valid.'
            );
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->is_active) {
            return redirect()->route('login')->with(
                'error',
                'Email Google ini belum terdaftar atau akunnya tidak aktif. Hubungi Direktur/Admin.'
            );
        }

        $googleId = (string) $googleUser->getId();
        $linkedElsewhere = $googleId !== '' && User::query()
            ->where('google_id', $googleId)
            ->whereKeyNot($user->id)
            ->exists();

        if ($googleId !== '' && ! $linkedElsewhere) {
            $user->forceFill(['google_id' => $googleId])->saveQuietly();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.$user->name.'.');
    }

    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
