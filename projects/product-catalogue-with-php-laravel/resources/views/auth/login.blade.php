@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <h1>Welcome back</h1>
    <p>Sign in to manage products and categories.</p>

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') aria-invalid="true" @enderror>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="checkbox"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>

        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>

    <p class="auth__switch">New here? <a href="{{ route('register') }}" class="text-link">Create an account</a></p>
@endsection
