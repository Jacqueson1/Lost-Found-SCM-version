@extends('layouts.app')

@section('title', 'Review claims')

@section('content')
    <div class="container">
        @include('admin.partials.nav', ['pendingCount' => $claims->total()])

        <div class="page-heading">
            <div>
                <p class="admin-eyebrow">ADMIN WORKSPACE</p>
                <h1>Claims awaiting review</h1>
                <p class="muted" style="margin: 7px 0 0">
                    Approve a valid claim to mark its item as claimed, or decline it to keep the item available.
                </p>
            </div>
            <div class="actions">
                <a class="button secondary" href="{{ route('admin.reports.index') }}">View reports</a>
            </div>
        </div>

        @if ($claims->isEmpty())
            <section class="card empty">
                <h2>No pending claims</h2>
                <p class="muted">All submitted claims have been reviewed. New claims will appear here automatically.</p>
            </section>
        @else
            <div class="admin-stack">
                @foreach ($claims as $claim)
                    <article class="card claim-review-card">
                        <div class="claim-review-header">
                            <div>
                                <div class="claim-review-title-row">
                                    <h2>{{ $claim->item->name }}</h2>
                                    <span class="badge">{{ $claim->status }}</span>
                                </div>
                                <p class="muted" style="margin: 4px 0 0; font-size: .9rem;">
                                    Location: <strong>{{ $claim->item->location }}</strong>
                                    &middot; Submitted {{ $claim->created_at->diffForHumans() }}
                                </p>
                            </div>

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
                        </div>

                        <div class="claim-meta-strip">
                            <div>
                                <span class="meta-label">Claimed by</span>
                                <span class="meta-value">{{ $claim->user->name }}</span>
                            </div>
                            <div>
                                <span class="meta-label">Email</span>
                                <span class="meta-value">{{ $claim->user->email }}</span>
                            </div>
                            <div>
                                <span class="meta-label">Phone</span>
                                <span class="meta-value">{{ $claim->user->phone ?: 'Not provided' }}</span>
                            </div>
                        </div>

                        <div class="claim-details-grid">
                            <div class="claim-detail-box">
                                <p class="meta-label">Why they believe it is theirs</p>
                                <p style="margin: 6px 0 0;">{{ $claim->explanation }}</p>
                            </div>
                            <div class="claim-detail-box">
                                <p class="meta-label">Identifying details</p>
                                <p style="margin: 6px 0 0;">{{ $claim->identifying_details }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pagination">{{ $claims->links() }}</div>
        @endif
    </div>
@endsection
