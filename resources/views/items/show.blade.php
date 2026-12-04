<x-layout>
<div class="max-w-3xl mx-auto bg-white p-6 rounded-xl shadow-sm border space-y-6">
    <div class="flex justify-between items-start">
        <div>
            <span class="text-xs uppercase font-bold px-2 py-1 rounded bg-blue-100 text-blue-800">
                {{ $item->categoryModel?->name ?? $item->category }} ({{ $item->type }})
            </span>
            <h1 class="text-2xl font-bold mt-2">{{ $item->title }}</h1>
            <p class="text-sm text-gray-500">Location: {{ $item->location }} • Date: {{ $item->formatted_date }} • By: {{ $item->user->name }}</p>
        </div>

        @auth
            @if(auth()->id() === $item->user_id || auth()->user()->is_admin)
                <div class="flex gap-2">
                    <a href="{{ route('items.edit', $item) }}" class="bg-amber-500 text-white px-3 py-1.5 rounded text-xs font-semibold">Edit</a>
                    <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Delete item?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="bg-red-600 text-white px-3 py-1.5 rounded text-xs font-semibold">Delete</button>
                    </form>
                </div>
            @endif
        @endauth
    </div>

    @if($item->image_path)
        <img src="{{ asset('storage/' . $item->image_path) }}" class="w-full max-h-80 object-cover rounded-lg">
    @endif

    <p class="text-gray-700">{{ $item->description }}</p>

    <!-- Pivot Table Data + updateExistingPivot Form -->
    <div class="border-t pt-4">
        <h2 class="font-bold text-sm mb-3">Attached Tags & Pivot Details</h2>
        @forelse($item->tags as $tag)
            <div class="flex flex-wrap items-center justify-between bg-gray-50 p-2 rounded border mb-2 text-xs">
                <div>
                    <strong>#{{ $tag->name }}</strong> — Note: <em>{{ $tag->pivot->tag_note }}</em>
                    @if($tag->pivot->is_primary) <span class="text-emerald-700 font-bold">[Primary]</span> @endif
                </div>
                @auth
                    @if(auth()->id() === $item->user_id || auth()->user()->is_admin)
                        <form method="POST" action="{{ route('items.tags.update', [$item, $tag]) }}" class="flex items-center gap-2">
                            @csrf @method('PATCH')
                            <input type="text" name="tag_note" value="{{ $tag->pivot->tag_note }}" class="border rounded px-2 py-1 text-xs">
                            <label><input type="checkbox" name="is_primary" value="1" {{ $tag->pivot->is_primary ? 'checked' : '' }}> Primary</label>
                            <button type="submit" class="bg-blue-900 text-white px-2 py-1 rounded">Update Pivot</button>
                        </form>
                    @endif
                @endauth
            </div>
        @empty
            <p class="text-xs text-gray-500">No tags attached.</p>
        @endforelse
    </div>
</div>
</x-layout>
