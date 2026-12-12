@extends('layouts.app')

@section('title', 'Add item')

@section('content')
    <div class="container" style="max-width: 760px">
        <div class="page-heading">
            <div>
                <h1> + Add an item</h1>
                <p class="muted" style="margin: 7px 0 0">Found a missing item? Report it by enter the details below.</p>
            </div>
            <a class="button secondary" href="{{ route('items.index') }}">Back to items</a>
        </div>

        <section class="card">
            @include('items.form', ['action' => route('items.store'), 'method' => 'POST', 'canSetStatus' => $canSetStatus])
        </section>
    </div>
@endsection
