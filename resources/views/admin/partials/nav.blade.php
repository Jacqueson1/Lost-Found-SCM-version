@php
    $pendingCount = $pendingCount ?? null;
@endphp

<div class="admin-workspace-bar no-print">
    <div class="admin-workspace-tabs" role="navigation" aria-label="Admin workspace">
        <a
            href="{{ route('admin.claims.index') }}"
            class="admin-tab {{ request()->routeIs('admin.claims.*') ? 'active' : '' }}"
        >
            <span>Review claims</span>
            @if ($pendingCount !== null)
                <span class="admin-tab-pill">{{ $pendingCount }}</span>
            @endif
        </a>
        <a
            href="{{ route('admin.reports.index') }}"
            class="admin-tab {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"
        >
            <span>Reporting &amp; Analytics</span>
        </a>
    </div>

    <a class="button secondary small" href="{{ route('items.index') }}">Browse items</a>
</div>
