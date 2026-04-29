<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use App\Services\PlatformSignupClientMirror;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    /**
     * @return array{client_id:?string, client_secret:?string, redirect:string}
     */
    private function googleConfig(): array
    {
        $credentials = User::platformGoogleOAuthCredentials();

        return [
            'client_id' => $credentials['client_id'],
            'client_secret' => $credentials['client_secret'],
            'redirect' => (string) config('services.google.redirect'),
        ];
    }

    /**
     * Redireciona para o consentimento Google OAuth.
     */
    public function redirect()
    {
        $cfg = $this->googleConfig();
        if (! $cfg['client_id'] || ! $cfg['client_secret']) {
            return redirect()
                ->route('login')
                ->with('error', 'Login Google está desativado. Configure as chaves na aba Integrações.');
        }

        config([
            'services.google.client_id' => $cfg['client_id'],
            'services.google.client_secret' => $cfg['client_secret'],
            'services.google.redirect' => $cfg['redirect'],
        ]);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Recebe o callback do Google, cria ou atualiza o utilizador e inicia sessão.
     */
    public function callback(): RedirectResponse
    {
        $cfg = $this->googleConfig();
        if (! $cfg['client_id'] || ! $cfg['client_secret']) {
            return redirect()
                ->route('login')
                ->with('error', 'Login Google está desativado. Configure as chaves na aba Integrações.');
        }

        config([
            'services.google.client_id' => $cfg['client_id'],
            'services.google.client_secret' => $cfg['client_secret'],
            'services.google.redirect' => $cfg['redirect'],
        ]);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()
                ->route('login')
                ->with('error', 'Sessão de login Google expirou. Tente novamente.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->with('error', 'Não foi possível concluir o login com Google. Verifique as credenciais OAuth ou tente mais tarde.');
        }

        $email = $googleUser->getEmail();
        if (! is_string($email) || $email === '') {
            return redirect()->route('login')->with('error', 'A conta Google não devolveu um e-mail válido.');
        }

        $user = User::query()
            ->where(function ($q) use ($googleUser, $email): void {
                $q->where('google_id', $googleUser->getId())
                    ->orWhere('email', $email);
            })
            ->first();

        $name = $googleUser->getName() ?: (string) Str::before($email, '@');

        if ($user === null) {
            $comercianteRole = Role::query()->where('name', Role::COMERCIANTE)->firstOrFail();

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'password' => null,
                'role_id' => $comercianteRole->id,
                'email_verified_at' => now(),
            ]);
        } else {
            if ($user->google_id === null) {
                $user->google_id = $googleUser->getId();
            }
            if ($user->email_verified_at === null) {
                $user->email_verified_at = now();
            }
            $user->save();
        }

        PlatformSignupClientMirror::attachMerchantSignupToSuperadminClients($user->fresh());

        $clientBaseSyncFailed = false;
        try {
            $cb = app(ClientBaseService::class);
            $cb->registerSignupUser($user->fresh());
            $cb->refreshCustomerRecordSnapshot($user->fresh());
        } catch (\Throwable $e) {
            report($e);
            $clientBaseSyncFailed = true;
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        LoginHistory::create([
            'user_id' => $user->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $redirect = redirect()->route('profile.edit', ['tab' => 'dados']);
        if ($clientBaseSyncFailed) {
            $redirect->with('warning', 'A sincronização com o sistema de pagamentos falhou. Verifique os logs ou as definições de integração.');
        }

        return $redirect;
    }
}
