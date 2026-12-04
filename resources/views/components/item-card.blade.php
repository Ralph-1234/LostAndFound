@props(['item'])

<div class="bg-white rounded-lg shadow-sm border overflow-hidden flex flex-col justify-between">
    <div>
        <a href="{{ route('items.show', $item) }}">
            @if($item->image_path)
                <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="w-full h-44 object-cover">
            @else
                <div class="w-full h-44 bg-gray-100 flex items-center justify-center text-gray-400 text-sm">No Photo</div>
            @endif
        </a>
        <div class="p-4">
            <div class="flex justify-between items-center mb-1">
                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded font-semibold">
                    {{ $item->categoryModel?->name ?? $item->category }}
                </span>
                <span class="text-xs font-bold uppercase {{ $item->status === 'resolved' ? 'text-gray-500' : 'text-emerald-600' }}">
                    {{ $item->status }}
                </span>
            </div>
            <a href="{{ route('items.show', $item) }}" class="font-bold text-lg text-gray-900 hover:text-blue-700 block">
                {{ $item->title }}
            </a>
            <p class="text-xs text-gray-500 mt-1">📍 {{ $item->location }} • {{ $item->formatted_date }}</p>
            <p class="text-xs text-gray-400 mt-1">Claims: {{ $item->claims_count ?? 0 }}</p>

            <!-- Pivot Tags Display -->
            <div class="flex flex-wrap gap-1 mt-2">
                @foreach($item->tags as $tag)
                    <span class="text-[11px] bg-gray-100 border px-2 py-0.5 rounded text-gray-700">
                        #{{ $tag->name }} ({{ $tag->pivot->tag_note }})
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="px-4 py-2 bg-gray-50 border-t flex justify-between items-center text-xs">
        <a href="{{ route('items.show', $item) }}" class="text-blue-700 font-semibold hover:underline">View Details &rarr;</a>
        @auth
            @if(auth()->id() === $item->user_id || auth()->user()->is_admin)
                <a href="{{ route('items.edit', $item) }}" class="text-amber-600 font-semibold hover:underline">Edit</a>
            @endif
        @endauth
    </div>
</div>
