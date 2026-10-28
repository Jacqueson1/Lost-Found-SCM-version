<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Item::class);
        $search = $request->string('search')->trim()->value();
        $items = Item::query()
            ->when($search, fn ($q) => $q->where('name', 'like', '%' . $search . '%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();
        $pendingClaimItemIds = Auth::user()?->hasRole('user')
            ? ItemClaim::query()
                ->whereIn('item_id', $items->getCollection()->modelKeys())
                ->where('status', 'pending')
                ->pluck('item_id')
                ->all()
            : [];

        return view('items.index', compact('items', 'pendingClaimItemIds', 'search'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Item::class);
        $canSetStatus = $request->user()->hasRole('admin');

        return view('items.create', compact('canSetStatus'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Item::class);

        $canSetStatus = $request->user()->hasRole('admin');
        $data = $this->validatedData($request, $canSetStatus);
        $data['image'] = $request->file('image')
            ? $this->storeImage($request->file('image'))
            : null;

        $request->user()->items()->create($data);

        return redirect()->route('items.index')->with('status', 'Item created successfully.');
    }

    public function show(Item $item): View
    {
        Gate::authorize('view', $item);

        return view('items.show', compact('item'));
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return view('items.edit', compact('item'));
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);
        $data = $this->validatedData($request, true, true);
        $previousImage = $item->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request->file('image'));
        } else {
            unset($data['image']);
        }

        $item->update($data);

        if ($request->hasFile('image') && $previousImage) {
            Storage::disk('public')->delete($previousImage);
        }

        return redirect()->route('items.show', $item)->with('status', 'Item updated successfully.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        $item->delete();

        return redirect()->route('items.index')->with('status', 'Item deleted successfully.');
    }

    /**
     * @return array{name: string, description: string, location: string, status: string, image?: UploadedFile|null}
     */
    private function validatedData(Request $request, bool $canSetStatus, bool $statusRequired = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:5120'],
            'status' => $canSetStatus
                ? [$statusRequired ? 'required' : 'sometimes', 'in:unclaimed,claimed']
                : ['prohibited'],
        ];
        $data = $request->validate($rules);

        if (! $canSetStatus || ! isset($data['status'])) {
            $data['status'] = 'unclaimed';
        }

        return $data;
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('items', 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the uploaded item image.');
        }

        return $path;
    }
}
