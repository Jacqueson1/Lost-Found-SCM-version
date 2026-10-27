@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="login-wrap">
        <p class="login-brand">Welcome back</p>
        <p class="muted" style="margin: 0 0 22px">Log in to manage your lost and found items.</p>

        <section class="card">
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: 500">
                        <input name="remember" type="checkbox" value="1" style="width: auto">
                        Remember me
                    </label>
                </div>

                <button class="button" type="submit" style="width: 100%">Log in</button>
            </form>
            <p class="muted" style="margin: 18px 0 0; text-align: center">
                New here? <a href="{{ route('register') }}">Create an account</a>
            </p>
        </section>
    </div>
@endsection
