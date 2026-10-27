<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemClaimReviewController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ItemClaim::class);

        $claims = ItemClaim::query()
            ->where('status', 'pending')
            ->with(['item', 'user'])
            ->oldest()
            ->paginate(20);

        return view('admin.claims.index', compact('claims'));
    }

    public function approve(ItemClaim $itemClaim): RedirectResponse
    {
        $this->decide($itemClaim, 'approved');

        return redirect()->route('admin.claims.index')->with('status', 'Claim approved. The item is now marked as claimed.');
    }

    public function decline(ItemClaim $itemClaim): RedirectResponse
    {
        $this->decide($itemClaim, 'declined');

        return redirect()->route('admin.claims.index')->with('status', 'Claim declined. The item remains unclaimed.');
    }

    private function decide(ItemClaim $itemClaim, string $decision): void
    {
        DB::transaction(function () use ($itemClaim, $decision): void {
            $claim = ItemClaim::query()->findOrFail($itemClaim->id);
            $item = Item::query()->lockForUpdate()->findOrFail($claim->item_id);
            $claim = $item->claims()->lockForUpdate()->findOrFail($claim->id);

            Gate::authorize($decision === 'approved' ? 'approve' : 'decline', $claim);

            if ($decision === 'approved' && $item->status !== 'unclaimed') {
                abort(409, 'This item is no longer available to claim.');
            }

            $claim->update([
                'status' => $decision,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            if ($decision === 'approved') {
                $item->update(['status' => 'claimed']);
            }
        });
    }
}
