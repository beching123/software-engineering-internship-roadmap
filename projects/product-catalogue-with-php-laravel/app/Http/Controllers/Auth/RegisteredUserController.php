<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** "Create account" for new administrators, protected by the registration code. */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['enabled' => $this->registrationEnabled()]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        // RegisterRequest has already refused the request if registration is switched off,
        // and has checked the registration code.
        $data = $request->validated();

        // The User model hashes the password automatically (see its "hashed" cast).
        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('successMessage', "Account created. Welcome, {$user->username}!");
    }

    private function registrationEnabled(): bool
    {
        return filled(config('catalogue.registration_code'));
    }
}
