@extends('layouts.app')

@section('title', 'Found items')

@section('content')
    <div class="container">
        <div class="page-heading">
            <div>
                <h1>Found items</h1>
                <p class="muted" style="margin: 7px 0 0">Browse items reported by the community.</p>
            </div>
            @can('create', \App\Models\Item::class)
                <a class="button" href="{{ route('items.create') }}">Add an item</a>
            @endcan
        </div>

        @if ($items->isEmpty())
            <section class="card empty">
                <h2>No items yet</h2>
                <p class="muted">There are no items to show right now.</p>
                @can('create', \App\Models\Item::class)
                    <a class="button" href="{{ route('items.create') }}">Add your first item</a>
                @endcan
            </section>
        @else
            <div class="grid">
                @foreach ($items as $item)
                    <article class="card item-card">
                        @if ($item->image)
                            <img class="item-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}">
                        @else
                            <div class="item-image-placeholder">No image</div>
                        @endif
                        <div class="item-card-body">
                            <div class="item-title">
                                <h2>{{ $item->name }}</h2>
                                <span class="badge {{ $item->status === 'claimed' ? 'claimed' : '' }}">{{ $item->status }}</span>
                            </div>
                            <p class="muted" style="margin: 10px 0">{{ \Illuminate\Support\Str::limit($item->description, 110) }}</p>
                            <p class="muted" style="margin: 0 0 16px">Location: {{ $item->location }}</p>
                            @if (auth()->user()?->hasRole('user')
                                && $item->user_id !== auth()->id()
                                && $item->status === 'unclaimed'
                                && ! in_array($item->id, $pendingClaimItemIds))
                                <a class="button secondary small" href="{{ route('items.claim.create', $item) }}">Claim this item</a>
                            @endif
                            @can('view', $item)
                                <a class="button secondary small" href="{{ route('items.show', $item) }}">View details</a>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pagination">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
