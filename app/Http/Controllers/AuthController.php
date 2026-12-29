<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Contracts\User as GoogleUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['demo' => self::demoEnabled()]);
    }

    public function redirectToGoogle()
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return $this->fail('Log masuk Google belum disediakan. Sila maklumkan kepada guru.');
        }

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        // Pengguna menekan "Batal" di halaman Google.
        if ($request->has('error')) {
            return $this->fail('Log masuk dibatalkan. Cuba lagi apabila anda bersedia.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Log masuk tidak berjaya. Sila cuba lagi.');
        }

        $result = $this->findOrCreateUser($googleUser);

        return $result instanceof User
            ? $this->enter($request, $result)
            : $this->fail($result);
    }

    /** Pintu masuk pembangunan sahaja, supaya sistem boleh diuji sebelum kelayakan Google disediakan. */
    public function demoLogin(Request $request, Role $role): RedirectResponse
    {
        abort_unless(self::demoEnabled(), 404);

        $user = User::where('email', "{$role->value}.demo@gamimath.test")->first();

        return $user
            ? $this->enter($request, $user)
            : $this->fail('Akaun demo belum wujud. Jalankan: php artisan db:seed');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function demoEnabled(): bool
    {
        return app()->environment('local') && config('gamimath.demo_login');
    }

    /**
     * Peranan datang daripada senarai guru yang didaftarkan awal (GuruSeeder).
     * E-mel yang tiada dalam rekod tidak sekali-kali menjadi guru.
     *
     * @return User|string Pengguna, atau mesej sebab log masuk ditolak.
     */
    private function findOrCreateUser(GoogleUser $googleUser): User|string
    {
        $unusable = 'Akaun Google ini tidak dapat digunakan. Sila maklumkan kepada guru.';
        $googleId = (string) $googleUser->getId();
        $email = strtolower(trim((string) $googleUser->getEmail()));

        // E-mel menentukan siapa guru, jadi hanya e-mel yang disahkan Google diterima.
        if ($googleId === '' || $email === '' || ($googleUser->user['email_verified'] ?? false) !== true) {
            return $unusable;
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first()
            ?? new User(['email' => $email]);

        // E-mel ini sudah dimiliki oleh akaun Google yang lain.
        if ($user->google_id !== null && $user->google_id !== $googleId) {
            return $unusable;
        }

        if (! $user->isGuru() && $reason = $this->muridRefusal($email)) {
            return $reason;
        }

        $user->google_id = $googleId;
        $user->name = $googleUser->getName() ?: str($email)->before('@')->toString();
        $user->save();

        return $user;
    }

    /** Sebab e-mel ini tidak boleh masuk sebagai murid, atau null jika boleh. */
    private function muridRefusal(string $email): ?string
    {
        $delimaRole = Role::fromDelimaEmail($email);

        if ($delimaRole === Role::Guru) {
            return 'Akaun guru ini belum didaftarkan dalam GamiMath. Sila hubungi pentadbir sistem.';
        }

        if ($delimaRole === null && config('gamimath.murid_delima_only')) {
            return 'Sila gunakan ID DELIMa murid untuk log masuk.';
        }

        return null;
    }

    private function enter(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->role->homeRoute());
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('ralat', $message);
    }
}
