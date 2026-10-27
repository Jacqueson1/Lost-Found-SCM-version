<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="field">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $item->name ?? '') }}" maxlength="255" required>
        @error('name') <p class="error">{{ $message }}</p> @enderror
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" required>{{ old('description', $item->description ?? '') }}</textarea>
        @error('description') <p class="error">{{ $message }}</p> @enderror
    </div>

    <div class="field">
        <label for="location">Location</label>
        <input id="location" name="location" type="text" value="{{ old('location', $item->location ?? '') }}" maxlength="255" required>
        @error('location') <p class="error">{{ $message }}</p> @enderror
    </div>

    @if ($canSetStatus)
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="unclaimed" @selected(old('status', $item->status ?? 'unclaimed') === 'unclaimed')>Unclaimed</option>
                <option value="claimed" @selected(old('status', $item->status ?? 'unclaimed') === 'claimed')>Claimed</option>
            </select>
            @error('status') <p class="error">{{ $message }}</p> @enderror
        </div>
    @endif

    <div class="field">
        <label for="image">Photo (optional)</label>
        <input id="image" name="image" type="file" accept="image/*">
        <p class="muted" style="font-size: .84rem">JPEG, PNG, GIF, or WebP; up to 5 MB.</p>
        @error('image') <p class="error">{{ $message }}</p> @enderror
        @if (!empty($item?->image))
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" style="display: block; max-width: 220px; max-height: 180px; margin-top: 12px; border-radius: 8px">
        @endif
    </div>

    <div class="actions">
        <button class="button" type="submit">{{ $method === 'POST' ? 'Create item' : 'Save changes' }}</button>
        <a class="button secondary" href="{{ route('items.index') }}">Cancel</a>
    </div>
</form>
