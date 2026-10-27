@extends('layouts.app')

@section('title', 'Claim item')

@section('content')
    <div class="container" style="max-width: 760px">
        <div class="page-heading">
            <div>
                <h1>Claim {{ $item->name }}</h1>
                <p class="muted" style="margin: 7px 0 0">Only you and the administrators can see your claim information.</p>
            </div>
            <a class="button secondary" href="{{ route('items.index') }}">Back to items</a>
        </div>

        <section class="card">
            <p><strong>Contact phone:</strong> {{ auth()->user()->phone }}</p>
            <form method="POST" action="{{ route('items.claim.store', $item) }}">
                @csrf
                <div class="field">
                    <label for="explanation">Why do you believe this item is yours?</label>
                    <textarea id="explanation" name="explanation" minlength="20" maxlength="5000" required>{{ old('explanation') }}</textarea>
                    @error('explanation') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="identifying_details">What details can identify it as yours?</label>
                    <textarea id="identifying_details" name="identifying_details" minlength="10" maxlength="5000" required>{{ old('identifying_details') }}</textarea>
                    @error('identifying_details') <p class="error">{{ $message }}</p> @enderror
                </div>

                <p class="muted">An administrator will review your claim. The item is not marked claimed unless your claim is approved.</p>
                <div class="actions">
                    <button class="button" type="submit">Submit claim</button>
                    <a class="button secondary" href="{{ route('claims.index') }}">My claims</a>
                </div>
            </form>
        </section>
    </div>
@endsection
