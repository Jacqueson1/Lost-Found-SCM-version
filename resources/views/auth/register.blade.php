@extends('layouts.app')

@section('title', 'Create account')

@section('content')
    <div class="login-wrap">
        <p class="login-brand">Create an account</p>
        <p class="muted" style="margin: 0 0 22px">Join Lost &amp; Found to add item listings.</p>

        <section class="card">
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autofocus autocomplete="name">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="phone">Phone number (optional)</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="32" autocomplete="tel">
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password">
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>

                <button class="button" type="submit" style="width: 100%">Create account</button>
            </form>
            <p class="muted" style="margin: 18px 0 0; text-align: center">
                Already registered? <a href="{{ route('login') }}">Log in</a>
            </p>
        </section>
    </div>
@endsection
