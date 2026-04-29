<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientBase\ClientBaseService;
use App\Services\PlatformSignupClientMirror;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'clientBaseSignupRequired' => RegisterUserRequest::isClientBaseRegistrationRequired(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $comercianteRole = Role::query()->where('name', Role::COMERCIANTE)->firstOrFail();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $comercianteRole->id,
            'email_verified_at' => now(),
            'phone' => isset($data['phone']) && $data['phone'] !== null && trim((string) $data['phone']) !== ''
                ? trim((string) $data['phone'])
                : null,
            'document' => isset($data['document']) && $data['document'] !== null && (string) $data['document'] !== ''
                ? (string) $data['document']
                : null,
        ]);

        event(new Registered($user));

        PlatformSignupClientMirror::attachMerchantSignupToSuperadminClients($user->fresh());

        $clientBaseSyncFailed = false;
        try {
            $cb = app(ClientBaseService::class);
            $cb->registerSignupUser($user);
            $cb->refreshCustomerRecordSnapshot($user->fresh());
        } catch (\Throwable $e) {
            report($e);
            $clientBaseSyncFailed = true;
        }

        Auth::login($user);

        $redirect = redirect()->route('profile.edit', ['tab' => 'dados']);

        if ($clientBaseSyncFailed) {
            $redirect->with('warning', 'A sua conta foi criada, mas a sincronização com o sistema de pagamentos falhou. Verifique os logs do servidor ou as definições de integração.');
        }

        return $redirect;
    }
}
