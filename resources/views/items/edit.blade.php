@extends('layouts.app')

@section('title', 'Edit item')

@section('content')
    <div class="container" style="max-width: 760px">
        <div class="page-heading">
            <div>
                <h1>Edit item</h1>
                <p class="muted" style="margin: 7px 0 0">Update the details for {{ $item->name }}.</p>
            </div>
            <a class="button secondary" href="{{ route('items.show', $item) }}">Cancel</a>
        </div>

        <section class="card">
            @include('items.form', ['action' => route('items.update', $item), 'method' => 'PUT', 'item' => $item, 'canSetStatus' => true])
        </section>
    </div>
@endsection
