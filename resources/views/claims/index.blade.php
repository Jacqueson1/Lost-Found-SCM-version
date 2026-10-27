@extends('layouts.app')

@section('title', 'My claims')

@section('content')
    <div class="container">
        <div class="page-heading">
            <div>
                <h1>My claims</h1>
                <p class="muted" style="margin: 7px 0 0">Check the review status of the claims you have submitted.</p>
            </div>
            <a class="button secondary" href="{{ route('items.index') }}">Browse items</a>
        </div>

        @if ($claims->isEmpty())
            <section class="card empty">
                <h2>No claims submitted</h2>
                <p class="muted">When you claim an item, its review status will appear here.</p>
            </section>
        @else
            <div class="grid">
                @foreach ($claims as $claim)
                    <article class="card">
                        <div class="item-title">
                            <h2>{{ $claim->item->name }}</h2>
                            <span class="badge {{ $claim->status === 'declined' ? 'claimed' : '' }}">{{ $claim->status }}</span>
                        </div>
                        <p><strong>Your explanation</strong></p>
                        <p>{{ $claim->explanation }}</p>
                        <p><strong>Identifying details</strong></p>
                        <p>{{ $claim->identifying_details }}</p>
                        <p class="muted">Submitted {{ $claim->created_at->format('M j, Y') }}</p>
                    </article>
                @endforeach
            </div>
            <div class="pagination">{{ $claims->links() }}</div>
        @endif
    </div>
@endsection
