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
                    <a href="{{ route('items.edit', $item) }}" class="bg-gray-500 text-white px-3 py-1.5 rounded text-xs font-semibold">Edit</a>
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

        <div class="border-t pt-4">
        <h2 class="font-bold text-sm mb-3">Items Tags & Notes</h2>
            @if($item->tags->isEmpty())
                <p class="text-xs text-gray-500">No tags attached.</p>
            @else
                {{-- The tags and their pivot data are public, because they describe the item. --}}
                <ul class="mb-4 space-y-1">
                    @foreach($item->tags as $tag)
                        <li class="text-xs text-gray-700">
                            <strong>#{{ $tag->name }}</strong>
                            @if($tag->pivot->tag_note) — Note: <em>{{ $tag->pivot->tag_note }}</em> @endif
                            @if($tag->pivot->is_primary) <span class="text-gray-500">[Primary]</span> @endif
                        </li>
                    @endforeach
                </ul>

                {{-- Only the owner or an admin may change the notes. --}}
                @auth
                    @if(auth()->id() === $item->user_id || auth()->user()->is_admin)
                        <form method="POST" action="{{ route('items.tags.update', [$item, $item->tags->first()]) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')

                            @foreach($item->tags as $tag)
                                <div class="flex flex-wrap items-center justify-between gap-3 bg-gray-50 p-3 rounded border text-xs">
                                    <div>
                                        <strong>#{{ $tag->name }}</strong>
                                        @if($tag->pivot->tag_note) — Note: <em>{{ $tag->pivot->tag_note }}</em> @endif
                                    </div>

                                    <div>
                                        <input type="text"
                                            name="tags[{{ $tag->id }}][tag_note]"
                                            value="{{ $tag->pivot->tag_note }}"
                                            class="border rounded px-2 py-1 text-xs">
                                    </div>
                                </div>
                            @endforeach

                            <button type="submit" class="bg-gray-600 hover:bg-red-600 text-white px-4 py-2 rounded text-xs font-semibold">
                                Save
                            </button>
                        </form>
                    @endif
                @endauth
            @endif

    </div>
</div>
</x-layout>
