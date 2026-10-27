@extends('layouts.app')

@section('title', $item->name)

@section('content')
    <div class="container" style="max-width: 850px">
        <div class="page-heading">
            <div>
                <h1>{{ $item->name }}</h1>
                <p class="muted" style="margin: 7px 0 0">Item details</p>
            </div>
            <div class="actions">
                <a class="button secondary" href="{{ route('items.index') }}">All items</a>
                <a class="button" href="{{ route('items.edit', $item) }}">Edit</a>
            </div>
        </div>

        <article class="card">
            @if ($item->image)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" style="display: block; width: 100%; max-height: 420px; object-fit: contain; background: #e9eee9; border-radius: 9px; margin-bottom: 22px">
            @endif
            <p><span class="badge {{ $item->status === 'claimed' ? 'claimed' : '' }}">{{ $item->status }}</span></p>
            <h2>Description</h2>
            <p>{{ $item->description }}</p>
            <h2 style="margin-top: 24px">Location</h2>
            <p>{{ $item->location }}</p>
            <p class="muted" style="margin-top: 24px">Added {{ $item->created_at->format('M j, Y') }}</p>

            <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Delete this item? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button class="button danger" type="submit">Delete item</button>
            </form>
        </article>
    </div>
@endsection
