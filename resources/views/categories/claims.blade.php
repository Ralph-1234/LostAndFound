<x-layout>
    <div class="max-w-5xl mx-auto px-4 py-10">
        <a href="{{ route('items.found') }}" class="text-sm text-emerald-700 hover:underline">&larr; Back to Found Items</a>

        <h1 class="mt-4 text-3xl font-bold text-gray-900">{{ $category->name }}</h1>
        <p class="mt-1 text-gray-600">
            Claims on the {{ $category->items_count }} {{ Str::plural('item', $category->items_count) }} in this category,
            reached through the items rather than queried one by one.
        </p>

        <div class="mt-8 bg-white rounded-xl shadow overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="p-4">Item</th>
                        <th class="p-4">Proof Described</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($claims as $claim)
                        <tr>
                            <td class="p-4 font-semibold text-gray-900">{{ $claim->item->title }}</td>
                            <td class="p-4 text-gray-600">{{ $claim->proof_description }}</td>
                            <td class="p-4">
                                <span class="text-xs uppercase font-bold {{ $claim->status === 'approved' ? 'text-emerald-600' : ($claim->status === 'rejected' ? 'text-gray-500' : 'text-amber-600') }}">
                                    {{ $claim->status }}
                                </span>
                            </td>
                            <td class="p-4 text-gray-500">{{ $claim->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-6 text-center text-gray-500">
                                No claims have been made on the items in this category yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $claims->links() }}</div>
    </div>
</x-layout>
