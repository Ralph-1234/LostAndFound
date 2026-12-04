
@csrf

<div>
    <label class="block text-sm font-semibold text-gray-700 mb-1">Report Type</label>
    <select name="type" required class="w-full border rounded-lg px-3 py-2">
        <option value="lost" {{ old('type', $item->type ?? '') === 'lost' ? 'selected' : '' }}>I Lost an Item</option>
        <option value="found" {{ old('type', $item->type ?? '') === 'found' ? 'selected' : '' }}>I Found an Item</option>
    </select>
    @error('type') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>

<div>
    <label class="block text-sm font-semibold text-gray-700 mb-1">Item Title</label>
    <input type="text" name="title" value="{{ old('title', $item->title ?? '') }}" required class="w-full border rounded-lg px-3 py-2">
    @error('title') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-semibold text-gray-700 mb-1">Category</label>
        <select name="category_id" required class="w-full border rounded-lg px-3 py-2">
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id', $item->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>
    <div>
        <label class="block text-sm font-semibold text-gray-700 mb-1">Date Lost / Found</label>
        <input type="date" name="date_reported" value="{{ old('date_reported', isset($item) ? $item->date_reported->format('Y-m-d') : date('Y-m-d')) }}" required class="w-full border rounded-lg px-3 py-2">
        @error('date_reported') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
    </div>
</div>

<div>
    <label class="block text-sm font-semibold text-gray-700 mb-1">Campus Location</label>
    <input type="text" name="location" value="{{ old('location', $item->location ?? '') }}" required class="w-full border rounded-lg px-3 py-2">
    @error('location') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>

<div>
    <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
    <textarea name="description" rows="3" required class="w-full border rounded-lg px-3 py-2">{{ old('description', $item->description ?? '') }}</textarea>
    @error('description') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>

<!-- Many-to-Many Tags +  Note -->
<div class="border p-3 rounded-lg bg-gray-50">
    <label class="block text-sm font-semibold text-gray-700 mb-1">Tags (Select one or more)</label>
    <div class="flex flex-wrap gap-3 mb-2">
        @php $selectedTags = old('tags', isset($item) ? $item->tags->pluck('id')->toArray() : []); @endphp
        @foreach($tags as $tag)
            <label class="inline-flex items-center text-xs gap-1">
                <input type="checkbox" name="tags[]" value="{{ $tag->id }}" {{ in_array($tag->id, $selectedTags) ? 'checked' : '' }}>
                {{ $tag->name }}
            </label>
        @endforeach
    </div>
    @if(isset($item))
        <label class="inline-flex items-center gap-2 text-xs text-red-700">
            <input type="checkbox" name="clear_tags" value="1">
            Remove all tags from this item
        </label>
        <p class="text-xs text-gray-500">Existing tags and notes are kept when you save without changing the selection. Select this option to remove all tags.</p>
    @endif
    <input type="text" name="tag_note" value="{{ old('tag_note') }}" placeholder="Tag note (e.g., Scratch on left side)" class="w-full border rounded px-2 py-1 text-xs">
    @error('tag_note') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>

<div>
    <label class="block text-sm font-semibold text-gray-700 mb-1">Photo (Optional)</label>
    <input type="file" name="image" accept="image/*" class="block w-full text-sm text-gray-600 border border-gray-300 rounded-lg cursor-pointer bg-gray-50
                    file:mr-4 file:py-2 file:px-4 file:rounded-l-lg file:border-0
                    file:text-sm file:font-semibold file:bg-gray-600 file:text-white
                     hover:file:bg-red-400">
    <p class="mt-1 text-xs text-gray-500">PNG, JPG, or WEBP (Max 2MB)</p>
    @error('image') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
</div>
        

<button type="submit" class="w-full bg-gray-600 hover:bg-red-600 text-white font-semibold py-2.5 rounded-lg">
    {{ $buttonText ?? 'Save Item' }}
</button>
