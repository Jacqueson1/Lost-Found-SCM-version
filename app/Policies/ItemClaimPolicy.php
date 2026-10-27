<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\ItemClaim;
use App\Models\User;

class ItemClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, ItemClaim $itemClaim): bool
    {
        return $user->hasRole('admin') || $itemClaim->user_id === $user->id;
    }

    public function create(User $user, Item $item): bool
    {
        return $user->hasRole('user')
            && $item->user_id !== $user->id
            && $item->status === 'unclaimed'
            && ! $item->claims()->where('status', 'pending')->exists();
    }

    public function approve(User $user, ItemClaim $itemClaim): bool
    {
        return $user->hasRole('admin') && $itemClaim->status === 'pending';
    }

    public function decline(User $user, ItemClaim $itemClaim): bool
    {
        return $user->hasRole('admin') && $itemClaim->status === 'pending';
    }
}
