@csrf

<div>
    <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">Category Name</label>
    <input type="text" id="name" name="name" required
           value="{{ old('name', $category->name ?? '') }}"
           class="w-full border rounded-lg px-3 py-2">
    @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
</div>

<div>
    <label for="office_location" class="block text-sm font-semibold text-gray-700 mb-1">Drop-off Office</label>
    <input type="text" id="office_location" name="office_location" required
           value="{{ old('office_location', $category->office_location ?? 'Security Office (UB GYM)') }}"
           class="w-full border rounded-lg px-3 py-2">
    @error('office_location') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
</div>

<div class="flex items-center gap-3 pt-2">
    <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-emerald-700">
        {{ $buttonText }}
    </button>
    <a href="{{ route('categories.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
</div>
