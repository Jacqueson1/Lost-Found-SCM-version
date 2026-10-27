@extends('layouts.app')

@section('title', 'Review claims')

@section('content')
    <div class="container">
        <div class="page-heading">
            <div>
                <h1>Claims awaiting review</h1>
                <p class="muted" style="margin: 7px 0 0">Approve a valid claim to mark its item as claimed, or decline it.</p>
            </div>
            <a class="button secondary" href="{{ route('items.index') }}">Browse items</a>
        </div>

        @if ($claims->isEmpty())
            <section class="card empty">
                <h2>No pending claims</h2>
                <p class="muted">New claims will appear here for review.</p>
            </section>
        @else
            <div class="grid">
                @foreach ($claims as $claim)
                    <article class="card">
                        <div class="item-title">
                            <h2>{{ $claim->item->name }}</h2>
                            <span class="badge">{{ $claim->status }}</span>
                        </div>
                        <p><strong>Claimed by:</strong> {{ $claim->user->name }}</p>
                        <p><strong>Email:</strong> {{ $claim->user->email }}</p>
                        <p><strong>Phone:</strong> {{ $claim->user->phone }}</p>
                        <p><strong>Why they believe it is theirs</strong></p>
                        <p>{{ $claim->explanation }}</p>
                        <p><strong>Identifying details</strong></p>
                        <p>{{ $claim->identifying_details }}</p>
                        <div class="actions">
                            <form method="POST" action="{{ route('admin.claims.approve', $claim) }}">
                                @csrf
                                <button class="button" type="submit">Approve claim</button>
                            </form>
                            <form method="POST" action="{{ route('admin.claims.decline', $claim) }}">
                                @csrf
                                <button class="button danger" type="submit">Decline claim</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination">{{ $claims->links() }}</div>
        @endif
    </div>
@endsection
