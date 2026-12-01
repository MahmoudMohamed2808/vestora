<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Staff roles that belong in the admin panel after login.
     *
     * @var array<int, string>
     */
    private const STAFF_ROLES = [
        'super-admin',
        'owner',
        'admin',
        'branch-manager',
        'cashier',
        'purchaser',
        'purchasing-manager',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, fn () => new class implements LoginResponse
        {
            public function toResponse($request)
            {
                /** @var User|null $user */
                $user = $request->user();

                $target = match (true) {
                    $user === null => config('fortify.home', '/dashboard'),
                    $user->hasAnyRole([
                        'super-admin', 'owner', 'admin', 'branch-manager',
                        'cashier', 'purchaser', 'purchasing-manager',
                    ]) => '/admin',
                    $user->customer !== null => route('account.overview', absolute: false),
                    default => config('fortify.home', '/dashboard'),
                };

                return $request->wantsJson()
                    ? response()->json(['two_factor' => false])
                    : redirect()->intended($target);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $identifier = trim((string) $request->input(Fortify::username()));
            $password = (string) $request->input('password');

            $user = User::query()
                ->where('is_active', true)
                ->where('email', $identifier)
                ->first();

            if ($user === null && preg_match('/^[0-9+\-\s]+$/', $identifier) === 1) {
                $normalised = preg_replace('/\s+/', '', $identifier);

                $user = User::query()
                    ->where('is_active', true)
                    ->whereHas('customer', fn ($query) => $query->where('phone', $normalised))
                    ->first();
            }

            if ($user === null || ! Hash::check($password, $user->password)) {
                return null;
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
