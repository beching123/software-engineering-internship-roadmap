@extends('layouts.auth')

@section('title', 'Create account')

@section('content')
    <h1>Create your account</h1>

    @if (! $enabled)
        <p>Registration is switched off. Ask the site owner to create an account for you.</p>
        <p class="auth__switch"><a href="{{ route('login') }}" class="text-link">Back to sign in</a></p>
    @else
        <p>Set up an administrator account to manage the shop.</p>

        <form method="POST" action="{{ route('register.store') }}" novalidate>
            @csrf

            <div class="field">
                <label for="username">Username</label>
                <input class="input" id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" required autofocus @error('username') aria-invalid="true" @enderror>
                @error('username') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="email">Email address</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required @error('password') aria-invalid="true" @enderror>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm password</label>
                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
            </div>
            <p class="hint">Use at least 8 characters.</p>

            <div class="field">
                <label for="registration_code">Registration code</label>
                <input class="input" id="registration_code" name="registration_code" type="password" autocomplete="off" required @error('registration_code') aria-invalid="true" @enderror>
                @error('registration_code') <p class="field-error">{{ $message }}</p> @enderror
                <p class="hint">Given to you by the site owner. It keeps strangers from creating admin accounts.</p>
            </div>

            <button type="submit" class="btn btn-primary">Create account</button>
        </form>

        <p class="auth__switch">Already have an account? <a href="{{ route('login') }}" class="text-link">Sign in</a></p>
    @endif
@endsection
