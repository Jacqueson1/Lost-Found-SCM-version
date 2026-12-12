@extends('layouts.app')

@section('title', 'Admin Reports')

@section('content')
    <div class="container">
        @include('admin.partials.nav', ['pendingCount' => $pendingReviewBadge])

        <div class="page-heading">
            <div>
                <p class="admin-eyebrow">ADMIN REPORTING MODULE</p>
                <h1>Lost &amp; Found Reports</h1>
                <p class="muted" style="margin: 7px 0 0">
                    Track item recovery rates, claim review performance, and location trends.
                </p>
            </div>
            <div class="actions no-print">
                <a class="button" href="{{ route('admin.reports.export', request()->query()) }}">Export CSV</a>
                <button class="button secondary" type="button" onclick="window.print()">Print report</button>
            </div>
        </div>

        {{-- Filters --}}
        <section class="card report-filter-card no-print">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="report-filter-grid">
                <div>
                    <label for="from">From date</label>
                    <input id="from" type="date" name="from" value="{{ $filters['from'] }}">
                </div>
                <div>
                    <label for="to">To date</label>
                    <input id="to" type="date" name="to" value="{{ $filters['to'] }}">
                </div>
                <div>
                    <label for="status">Item status</label>
                    <select id="status" name="status">
                        <option value="all" @selected($filters['status'] === 'all')>All statuses</option>
                        <option value="unclaimed" @selected($filters['status'] === 'unclaimed')>Unclaimed</option>
                        <option value="claimed" @selected($filters['status'] === 'claimed')>Claimed</option>
                    </select>
                </div>
                <div>
                    <label for="location">Location</label>
                    <select id="location" name="location">
                        <option value="">All locations</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc }}" @selected($filters['location'] === $loc)>{{ $loc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="report-filter-actions">
                    <button class="button" type="submit">Apply filters</button>
                    @if ($filters['from'] !== '' || $filters['to'] !== '' || $filters['status'] !== 'all' || $filters['location'] !== '')
                        <a class="button secondary" href="{{ route('admin.reports.index') }}">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        {{-- KPI Summary Cards --}}
        <section class="report-kpi-grid" aria-label="Key metrics">
            <article class="card kpi-card">
                <span class="kpi-label">Total Items Reported</span>
                <strong class="kpi-value">{{ $metrics['total_items'] }}</strong>
                <span class="kpi-sub">
                    {{ $metrics['claimed_items'] }} claimed &middot; {{ $metrics['unclaimed_items'] }} unclaimed
                </span>
            </article>

            <article class="card kpi-card">
                <span class="kpi-label">Recovery Rate</span>
                <strong class="kpi-value">{{ $metrics['recovery_rate'] }}%</strong>
                <span class="kpi-sub">Share of reported items reunited</span>
            </article>

            <article class="card kpi-card">
                <span class="kpi-label">Total Claims</span>
                <strong class="kpi-value">{{ $metrics['total_claims'] }}</strong>
                <span class="kpi-sub">
                    {{ $metrics['approved_claims'] }} approved &middot; {{ $metrics['pending_claims'] }} pending &middot; {{ $metrics['declined_claims'] }} declined
                </span>
            </article>

            <article class="card kpi-card">
                <span class="kpi-label">Avg. Review Time</span>
                <strong class="kpi-value">
                    {{ $metrics['avg_review_hours'] !== null ? $metrics['avg_review_hours'] . ' hrs' : '—' }}
                </strong>
                <span class="kpi-sub">{{ $metrics['total_users'] }} registered users</span>
            </article>
        </section>

        {{-- Visual Breakdowns --}}
        <div class="report-two-col">
            <section class="card">
                <h2>Status Breakdown</h2>

                @php
                    $itemTotal = max($metrics['total_items'], 1);
                    $claimedPct = $metrics['total_items'] > 0 ? round(($metrics['claimed_items'] / $itemTotal) * 100) : 0;
                    $unclaimedPct = $metrics['total_items'] > 0 ? 100 - $claimedPct : 0;

                    $claimTotal = max($metrics['total_claims'], 1);
                    $approvedPct = $metrics['total_claims'] > 0 ? round(($metrics['approved_claims'] / $claimTotal) * 100) : 0;
                    $pendingPct = $metrics['total_claims'] > 0 ? round(($metrics['pending_claims'] / $claimTotal) * 100) : 0;
                    $declinedPct = $metrics['total_claims'] > 0 ? max(0, 100 - $approvedPct - $pendingPct) : 0;
                @endphp

                <div class="breakdown-group">
                    <div class="breakdown-header">
                        <span>Items ({{ $metrics['total_items'] }})</span>
                        <span class="muted">{{ $claimedPct }}% claimed</span>
                    </div>
                    <div class="progress-track" aria-label="Items status breakdown">
                        <div class="progress-segment success" style="width: {{ $claimedPct }}%" title="Claimed: {{ $metrics['claimed_items'] }}"></div>
                        <div class="progress-segment neutral" style="width: {{ $unclaimedPct }}%" title="Unclaimed: {{ $metrics['unclaimed_items'] }}"></div>
                    </div>
                    <div class="legend-row">
                        <span><i class="legend-dot success"></i> Claimed ({{ $metrics['claimed_items'] }})</span>
                        <span><i class="legend-dot neutral"></i> Unclaimed ({{ $metrics['unclaimed_items'] }})</span>
                    </div>
                </div>

                <div class="breakdown-group" style="margin-top: 22px;">
                    <div class="breakdown-header">
                        <span>Claims ({{ $metrics['total_claims'] }})</span>
                        <span class="muted">{{ $approvedPct }}% approved</span>
                    </div>
                    <div class="progress-track" aria-label="Claims status breakdown">
                        <div class="progress-segment success" style="width: {{ $approvedPct }}%" title="Approved: {{ $metrics['approved_claims'] }}"></div>
                        <div class="progress-segment warning" style="width: {{ $pendingPct }}%" title="Pending: {{ $metrics['pending_claims'] }}"></div>
                        <div class="progress-segment danger" style="width: {{ $declinedPct }}%" title="Declined: {{ $metrics['declined_claims'] }}"></div>
                    </div>
                    <div class="legend-row">
                        <span><i class="legend-dot success"></i> Approved ({{ $metrics['approved_claims'] }})</span>
                        <span><i class="legend-dot warning"></i> Pending ({{ $metrics['pending_claims'] }})</span>
                        <span><i class="legend-dot danger"></i> Declined ({{ $metrics['declined_claims'] }})</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <h2>Top Locations</h2>
                @if ($topLocations->isEmpty())
                    <p class="muted">No location data matches the selected filters.</p>
                @else
                    @php
                        $maxLocationCount = max($topLocations->max('total_count'), 1);
                    @endphp
                    <div class="location-bars">
                        @foreach ($topLocations as $locRow)
                            @php
                                $widthPct = round(($locRow->total_count / $maxLocationCount) * 100);
                            @endphp
                            <div class="location-bar-item">
                                <div class="breakdown-header">
                                    <strong>{{ $locRow->location }}</strong>
                                    <span class="muted">
                                        {{ $locRow->total_count }} total ({{ $locRow->claimed_count }} claimed)
                                    </span>
                                </div>
                                <div class="progress-track">
                                    <div class="progress-segment accent" style="width: {{ $widthPct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- 6-Month Activity Trend --}}
        <section class="card" style="margin-top: 20px;">
            <div class="breakdown-header" style="margin-bottom: 16px;">
                <h2 style="margin: 0;">6-Month Activity Trend</h2>
                <div class="legend-row" style="margin: 0;">
                    <span><i class="legend-dot accent"></i> Items reported</span>
                    <span><i class="legend-dot success"></i> Claims approved</span>
                </div>
            </div>
            @php
                $maxMonthly = max(
                    collect($monthlyTrends)->max('items') ?? 0,
                    collect($monthlyTrends)->max('approved_claims') ?? 0,
                    1
                );
            @endphp
            <div class="trend-grid">
                @foreach ($monthlyTrends as $month)
                    @php
                        $itemsHeight = $month['items'] > 0 ? max(8, round(($month['items'] / $maxMonthly) * 100)) : 0;
                        $claimsHeight = $month['approved_claims'] > 0 ? max(8, round(($month['approved_claims'] / $maxMonthly) * 100)) : 0;
                    @endphp
                    <div class="trend-col">
                        <div class="trend-bars">
                            <div class="trend-bar accent" style="height: {{ $itemsHeight }}%" title="{{ $month['items'] }} items reported">
                                @if ($month['items'] > 0)
                                    <span>{{ $month['items'] }}</span>
                                @endif
                            </div>
                            <div class="trend-bar success" style="height: {{ $claimsHeight }}%" title="{{ $month['approved_claims'] }} claims approved">
                                @if ($month['approved_claims'] > 0)
                                    <span>{{ $month['approved_claims'] }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="trend-label">{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Detailed Items Report --}}
        <section class="card" style="margin-top: 20px;">
            <div class="breakdown-header" style="margin-bottom: 14px;">
                <h2 style="margin: 0;">Items Report</h2>
                <span class="muted">{{ $recentItems->total() }} matching items</span>
            </div>

            @if ($recentItems->isEmpty())
                <p class="muted">No items found for the selected filters.</p>
            @else
                <div class="table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Location</th>
                                <th>Reported By</th>
                                <th>Status</th>
                                <th>Claims</th>
                                <th>Reported On</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentItems as $item)
                                <tr>
                                    <td><strong>{{ $item->name }}</strong></td>
                                    <td>{{ $item->location }}</td>
                                    <td>{{ $item->user?->name ?? 'Unknown' }}</td>
                                    <td>
                                        <span class="badge {{ $item->status === 'claimed' ? 'claimed' : '' }}">
                                            {{ $item->status }}
                                        </span>
                                    </td>
                                    <td>{{ $item->claims_count }}</td>
                                    <td>{{ $item->created_at?->format('M d, Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination">{{ $recentItems->links() }}</div>
            @endif
        </section>

        {{-- Recent Claim Review Audit Log --}}
        <section class="card" style="margin-top: 20px;">
            <h2 style="margin-bottom: 14px;">Recent Claim Review Decisions</h2>

            @if ($recentReviewedClaims->isEmpty())
                <p class="muted">No reviewed claims match the selected filters.</p>
            @else
                <div class="table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Claimant</th>
                                <th>Decision</th>
                                <th>Reviewed By</th>
                                <th>Reviewed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentReviewedClaims as $claim)
                                <tr>
                                    <td><strong>{{ $claim->item?->name ?? 'Deleted item' }}</strong></td>
                                    <td>{{ $claim->user?->name ?? 'Unknown' }}</td>
                                    <td>
                                        <span class="badge {{ $claim->status === 'declined' ? 'declined' : '' }}">
                                            {{ $claim->status }}
                                        </span>
                                    </td>
                                    <td>{{ $claim->reviewer?->name ?? 'System' }}</td>
                                    <td>{{ $claim->reviewed_at?->format('M d, Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
