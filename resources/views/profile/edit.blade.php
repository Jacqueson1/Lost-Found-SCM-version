@extends('layouts.app')

@section('title', 'My profile')

@section('content')
    <div class="container" style="max-width: 760px">
        <div class="page-heading">
            <div>
                <h1>My profile</h1>
                <p class="muted" style="margin: 7px 0 0">Update your contact details and account password.</p>
            </div>
            <a class="button secondary" href="{{ route('items.index') }}">Back to items</a>
        </div>

        <section class="card">
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="phone">Phone number</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="32" autocomplete="tel">
                    <p class="muted">A phone number is required to submit an item claim.</p>
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <h2 style="margin-top: 26px">Change password (optional)</h2>
                <div class="field">
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                    @error('current_password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password">
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
                </div>

                <button class="button" type="submit">Save profile</button>
            </form>
        </section>
    </div>
@endsection
