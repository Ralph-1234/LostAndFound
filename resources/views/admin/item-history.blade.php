<x-layout>
<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Item History</h1>
        <p class="text-sm text-gray-600">{{ $item->title }} ({{ $item->type }})</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="text-sm text-blue-700 hover:underline font-semibold">&larr; Back to Dashboard</a>
</div>

<div class="bg-white rounded-lg shadow-sm border overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-100 text-xs uppercase text-gray-600">
            <tr>
                <th class="p-4">Date</th>
                <th class="p-4">Action</th>
                <th class="p-4">State</th>
                <th class="p-4">Administrator</th>
                <th class="p-4">Claimant</th>
                <th class="p-4">Reason</th>
            </tr>
        </thead>
        <tbody class="divide-y text-sm">
            @forelse($history as $entry)
                <tr>
                    <td class="p-4 text-gray-500">{{ $entry->created_at->format('M d, Y H:i') }}</td>
                    <td class="p-4 font-semibold">{{ str_replace('_', ' ', $entry->event) }}</td>
                    <td class="p-4">{{ $entry->from_status ?? '—' }} → {{ $entry->to_status ?? '—' }}</td>
                    <td class="p-4">{{ $entry->actor?->name ?? 'No longer available' }}</td>
                    <td class="p-4">{{ $entry->claim?->user?->name ?? '—' }}</td>
                    <td class="p-4">{{ $entry->reason ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-6 text-center text-gray-500">No administrative actions recorded for this item.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $history->links() }}
</div>
</x-layout>
