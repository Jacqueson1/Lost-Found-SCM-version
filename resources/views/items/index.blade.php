@extends('layouts.app')

@section('title', 'Found items')

@section('content')
    <div class="container">
        <div class="page-heading">
            <div>
                <p class=""muted style="margin: 7px 0 0">UNIVERSITY LOST &amp; FOUND</p>
                <h1 style="font-weight: 700;">Found it, Report it, </h1>
                <h1 style="font-weight: 700;"><span style="color: #A78BFA;">Reunite </span><span style="color: #F5A8E9;">with it</span> .</span></h1>
                <p class="muted" style="margin: 7px 0 0">Browse items reported by the community or report one you found.</p>
            </div>
            @can('create', \App\Models\Item::class)
                <a class="button" href="{{ route('items.create') }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <path d="M12 5v14M5 12h14"/>
    </svg> Add an item</a>
            @endcan
        </div>

        <form method="GET" action="{{ route('items.index') }}" role="search" style="margin-bottom: 24px">
            <div style="display: flex; gap: 10px; align-items: center;">
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by item name…"
                    aria-label="Search items"
                    style="max-width: 360px;"
                >
                <button class="button secondary small" type="submit">Search</button>
                @if ($search)
                    <a class="button secondary small" href="{{ route('items.index') }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($search && $items->isEmpty())
            <section class="card empty">
                <h2>No results found</h2>
                <p class="muted">No items matched "<strong>{{ $search }}</strong>". Try a different name.</p>
                <a class="button secondary small" href="{{ route('items.index') }}">Clear search</a>
            </section>
        @elseif ($items->isEmpty())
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
