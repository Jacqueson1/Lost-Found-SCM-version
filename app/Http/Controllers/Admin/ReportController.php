<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $filters = $this->extractFilters($request);

        $itemsQuery = $this->filteredItemsQuery($filters);
        $claimsQuery = $this->filteredClaimsQuery($filters);

        $totalItems = (clone $itemsQuery)->count();
        $claimedItems = (clone $itemsQuery)->where('status', 'claimed')->count();
        $unclaimedItems = (clone $itemsQuery)->where('status', 'unclaimed')->count();
        $recoveryRate = $totalItems > 0 ? round(($claimedItems / $totalItems) * 100, 1) : 0.0;

        $totalClaims = (clone $claimsQuery)->count();
        $pendingClaims = (clone $claimsQuery)->where('status', 'pending')->count();
        $approvedClaims = (clone $claimsQuery)->where('status', 'approved')->count();
        $declinedClaims = (clone $claimsQuery)->where('status', 'declined')->count();

        $avgReviewHours = $this->calculateAverageReviewHours(clone $claimsQuery);

        $totalUsers = User::query()->count();
        $pendingReviewBadge = ItemClaim::query()->where('status', 'pending')->count();

        $topLocations = $this->filteredItemsQuery([
            'from' => $filters['from'],
            'to' => $filters['to'],
            'status' => $filters['status'],
            'location' => '',
        ])
            ->selectRaw('location, COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'claimed' THEN 1 ELSE 0 END) as claimed_count")
            ->selectRaw("SUM(CASE WHEN status = 'unclaimed' THEN 1 ELSE 0 END) as unclaimed_count")
            ->groupBy('location')
            ->orderByDesc('total_count')
            ->limit(6)
            ->get();

        $monthlyTrends = $this->buildMonthlyTrends($filters);

        $recentItems = (clone $itemsQuery)
            ->with('user')
            ->withCount('claims')
            ->latest()
            ->paginate(10, ['*'], 'items_page')
            ->withQueryString();

        $recentReviewedClaims = (clone $claimsQuery)
            ->whereIn('status', ['approved', 'declined'])
            ->with(['item', 'user', 'reviewer'])
            ->latest('reviewed_at')
            ->limit(10)
            ->get();

        $locations = Item::query()
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        return view('admin.reports.index', [
            'filters' => $filters,
            'locations' => $locations,
            'pendingReviewBadge' => $pendingReviewBadge,
            'metrics' => [
                'total_items' => $totalItems,
                'claimed_items' => $claimedItems,
                'unclaimed_items' => $unclaimedItems,
                'recovery_rate' => $recoveryRate,
                'total_claims' => $totalClaims,
                'pending_claims' => $pendingClaims,
                'approved_claims' => $approvedClaims,
                'declined_claims' => $declinedClaims,
                'avg_review_hours' => $avgReviewHours,
                'total_users' => $totalUsers,
            ],
            'topLocations' => $topLocations,
            'monthlyTrends' => $monthlyTrends,
            'recentItems' => $recentItems,
            'recentReviewedClaims' => $recentReviewedClaims,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAdmin();

        $filters = $this->extractFilters($request);

        $items = $this->filteredItemsQuery($filters)
            ->with('user')
            ->withCount('claims')
            ->latest()
            ->get();

        $filename = 'lost-found-report-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($items): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Item ID',
                'Item Name',
                'Location',
                'Status',
                'Reported By',
                'Reporter Email',
                'Total Claims',
                'Reported At',
            ]);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->id,
                    $item->name,
                    $item->location,
                    ucfirst($item->status),
                    $item->user?->name ?? 'Unknown',
                    $item->user?->email ?? '',
                    $item->claims_count,
                    $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
    }

    /**
     * @return array{from: string, to: string, status: string, location: string}
     */
    private function extractFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:all,unclaimed,claimed'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'from' => (string) ($validated['from'] ?? ''),
            'to' => (string) ($validated['to'] ?? ''),
            'status' => (string) ($validated['status'] ?? 'all'),
            'location' => trim((string) ($validated['location'] ?? '')),
        ];
    }

    /**
     * @param  array{from: string, to: string, status: string, location: string}  $filters
     */
    private function filteredItemsQuery(array $filters): Builder
    {
        return Item::query()
            ->when($filters['from'] !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when(in_array($filters['status'], ['unclaimed', 'claimed'], true), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['location'] !== '', fn (Builder $q) => $q->where('location', $filters['location']));
    }

    /**
     * @param  array{from: string, to: string, status: string, location: string}  $filters
     */
    private function filteredClaimsQuery(array $filters): Builder
    {
        return ItemClaim::query()
            ->when($filters['from'] !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when(
                in_array($filters['status'], ['unclaimed', 'claimed'], true) || $filters['location'] !== '',
                fn (Builder $q) => $q->whereHas('item', function (Builder $itemQuery) use ($filters): void {
                    $itemQuery
                        ->when(in_array($filters['status'], ['unclaimed', 'claimed'], true), fn (Builder $iq) => $iq->where('status', $filters['status']))
                        ->when($filters['location'] !== '', fn (Builder $iq) => $iq->where('location', $filters['location']));
                })
            );
    }

    private function calculateAverageReviewHours(Builder $claimsQuery): ?float
    {
        $reviewed = $claimsQuery
            ->whereNotNull('reviewed_at')
            ->get(['created_at', 'reviewed_at']);

        if ($reviewed->isEmpty()) {
            return null;
        }

        $totalMinutes = $reviewed->sum(function (ItemClaim $claim): int {
            return (int) $claim->created_at->diffInMinutes($claim->reviewed_at);
        });

        return round(($totalMinutes / $reviewed->count()) / 60, 1);
    }

    /**
     * @param  array{from: string, to: string, status: string, location: string}  $filters
     * @return array<int, array{label: string, items: int, approved_claims: int}>
     */
    private function buildMonthlyTrends(array $filters): array
    {
        $months = [];
        $end = $filters['to'] !== '' ? Carbon::parse($filters['to'])->startOfMonth() : now()->startOfMonth();

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = (clone $end)->subMonths($i)->startOfMonth();
            $monthEnd = (clone $monthStart)->endOfMonth();

            $itemsCount = $this->filteredItemsQuery($filters)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();

            $approvedCount = $this->filteredClaimsQuery($filters)
                ->where('status', 'approved')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();

            $months[] = [
                'label' => $monthStart->format('M Y'),
                'items' => $itemsCount,
                'approved_claims' => $approvedCount,
            ];
        }

        return $months;
    }
}
