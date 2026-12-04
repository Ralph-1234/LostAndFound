<x-layout>


<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Lost Items Directory</h1>
        <p class="text-gray-600 text-sm">Browse items students and staff have reported missing.</p>
    </div>

    <!-- Search & Filter -->
    <form method="GET" action="{{ route('items.lost') }}" class="flex flex-wrap gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or location..."
               class="border rounded-lg px-3 py-2 text-sm">
        <select name="category_id" class="border rounded-lg px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        
        <select name="status" class="border rounded-lg px-3 py-2 text-sm">
            <option value="open" {{ request('status', 'open') === 'open' ? 'selected' : '' }}>Open Items</option>
            <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
        </select>

        <button type="submit" class="bg-red-500 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-500">Search</button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    @forelse($items as $item)
        <div class="bg-white rounded-lg shadow-sm border overflow-hidden flex flex-col justify-between">
            <div>
                @if($item->image_path)
                    <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->title }}" class="w-full h-48 object-cover">
                @else
                    <div class="w-full h-48 bg-gray-100 flex items-center justify-center text-gray-400">No Photo Provided</div>
                @endif
                <div class="p-5">
                    <div class="flex justify-between items-center mb-2">
                        <a href="{{ route('categories.claims', $item->categoryModel) }}" class="text-xs bg-red-100 text-red-800 px-2.5 py-0.5 rounded-full font-semibold hover:bg-red-200">{{ $item->categoryModel->name }}</a>
                        <span class="text-xs uppercase font-bold {{ $item->status === 'resolved' ? 'text-green-600' : 'text-amber-600' }}">
                            {{ $item->status }}
                        </span>
                    </div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $item->title }}</h2>
                    <p class="text-sm text-gray-600 mt-1">{{ $item->description }}</p>
                    <x-tag-list :item="$item" />
                    <div class="mt-4 text-xs text-gray-500 space-y-1">
                        <p><strong>Last Seen:</strong> {{ $item->location }}</p>
                        <p><strong>Date Lost:</strong> {{ $item->date_reported->format('M d, Y') }}</p>
                    </div>
                    @auth
                        @if($item->status === 'open' && (auth()->id() === $item->user_id || auth()->user()->is_admin))
                            <form method="POST" action="{{ route('items.status', $item) }}" class="mt-3 pt-3 border-t flex items-center justify-between gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-1.5 px-3 rounded text-xs font-semibold">
                                    Mark as Recovered
                                </button>
                            </form>
                        @elseif($item->status === 'resolved' && auth()->user()->is_admin)
                            <form method="POST" action="{{ route('admin.items.reopen', $item) }}" class="mt-3 pt-3 border-t space-y-2">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="reopen-reason-{{ $item->id }}">Reason for reopening</label>
                                <input id="reopen-reason-{{ $item->id }}" name="reason" required minlength="5" maxlength="1000" placeholder="Reason for reopening" class="w-full border rounded px-2 py-1 text-xs">
                                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-blue-950 py-1.5 px-3 rounded text-xs font-semibold">
                                    Reopen Item
                                </button>
                            </form>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-3 text-center py-12 bg-white rounded-lg border">
            <p class="text-gray-500">No lost items matched your search.</p>
        </div>
    @endforelse
</div>

<div class="mt-6">
    {{ $items->withQueryString()->links() }}
</div>
</x-layout>
