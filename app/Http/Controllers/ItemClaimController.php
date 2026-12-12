<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemClaimController extends Controller
{
    public function index(Request $request): View
    {
        $claims = $request->user()
            ->itemClaims()
            ->with('item')
            ->latest()
            ->paginate(12);

        return view('claims.index', compact('claims'));
    }

    public function create(Request $request, Item $item): View|RedirectResponse
    {
        Gate::authorize('create', [ItemClaim::class, $item]);

        if (! $request->user()->phone) {
            return redirect()
                ->route('profile.edit')
                ->with('status', 'Add a phone number to your profile before submitting a claim.');
        }

        return view('claims.create', compact('item'));
    }

    public function store(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('create', [ItemClaim::class, $item]);

        if (! $request->user()->phone) {
            return redirect()
                ->route('profile.edit')
                ->with('status', 'Add a phone number to your profile before submitting a claim.');
        }

        $validated = $request->validate([
            'explanation' => ['required', 'string', 'min:20', 'max:5000'],
            'identifying_details' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        DB::transaction(function () use ($item, $request, $validated): void {
            $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->id);
            Gate::authorize('create', [ItemClaim::class, $lockedItem]);

            $lockedItem->claims()->create([
                ...$validated,
                'user_id' => $request->user()->id,
                'status' => 'pending',
            ]);
        });

        return redirect()
            ->route('claims.index')
            ->with('status', 'Your claim has been submitted for admin review.');
    }
}
// move bitvh get out daway