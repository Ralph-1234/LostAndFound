<x-layout>
<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Reported Items</h1>
            <p class="text-sm text-gray-600">Manage, edit details, or update tags on items you reported.</p>
        </div>
        <a href="{{ route('items.create') }}" class="bg-red-700 hover:bg-red-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">
            + Report New Item
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse($items as $item)
            <x-item-card :item="$item" />
        @empty
            <div class="col-span-3 text-center py-12 bg-white rounded-lg border">
                <p class="text-gray-500">You haven't reported any items yet.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $items->links() }}
    </div>
</div>
</x-layout>
