<x-layout>
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Admin Dashboard</h1>
    <a href="{{ route('admin.claims') }}" class="bg-amber-100 hover:bg-amber-200 text-amber-950 border-amber-400 font-semibold px-4 py-2 rounded-lg text-sm">
        Manage Claim Requests ({{ $stats['pending_claims'] }} Pending)
    </a>
</div>

<!-- Admin Metrics -->
<div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-8">
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Total Reports</div>
        <div class="text-2xl font-bold">{{ $stats['total_items'] }}</div>
    </div>
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Open Lost</div>
        <div class="text-2xl font-bold text-red-600">{{ $stats['open_lost'] }}</div>
    </div>
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Open Found</div>
        <div class="text-2xl font-bold text-emerald-600">{{ $stats['open_found'] }}</div>
    </div>
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Pending Claims</div>
        <div class="text-2xl font-bold text-amber-600">{{ $stats['pending_claims'] }}</div>
    </div>
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Resolved</div>
        <div class="text-2xl font-bold text-blue-600">{{ $stats['resolved_items'] }}</div>
    </div>
    <div class="bg-white p-4 rounded-lg border shadow-sm">
        <div class="text-xs text-gray-500 uppercase">Archived</div>
        <div class="text-2xl font-bold text-gray-600">{{ $stats['archived_items'] }}</div>
    </div>
</div>

<!-- All Reported Items Table -->
<div class="bg-white rounded-lg shadow-sm border overflow-x-auto">
    <div class="p-4 border-b font-bold text-gray-800">All Reported Items</div>
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-100 text-xs uppercase text-gray-600">
            <tr>
                <th class="p-4">Item</th>
                <th class="p-4">Type</th>
                <th class="p-4">Category</th>
                <th class="p-4">Location</th>
                <th class="p-4">Reported By</th>
                <th class="p-4">Status</th>
                <th class="p-4">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y text-sm">
            @foreach($items as $item)
                <tr>
                    <td class="p-4 font-semibold">{{ $item->title }}</td>
                    <td class="p-4 uppercase text-xs font-bold {{ $item->type === 'lost' ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $item->type }}
                    </td>
                    <td class="p-4">{{ $item->categoryModel->name }}</td>
                    <td class="p-4">{{ $item->location }}</td>
                    <td class="p-4">{{ $item->user->name }}</td>
                    <td class="p-4 uppercase text-xs font-semibold">{{ $item->trashed() ? 'archived' : $item->status }}</td>
                    <td class="p-4 flex items-center whitespace-nowrap gap-3">
                        <a href="{{ route('admin.items.history', $item) }}" class="text-blue-700 hover:underline text-xs font-semibold">History</a>
                        @if($item->trashed())
                            <form method="POST" action="{{ route('admin.items.restore', $item) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-emerald-700 hover:underline text-xs font-semibold">Restore</button>
                            </form>
                        @else
                            @if(($item->type === 'lost' && $item->status === 'open') || ($item->type === 'found' && $item->status === 'claimed'))
                                <form method="POST" action="{{ route('items.status', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="resolved">
                                    <button type="submit" class="text-emerald-600 hover:underline text-xs font-semibold">
                                        {{ $item->type === 'lost' ? 'Mark Recovered' : 'Confirm Handover' }}
                                    </button>
                                </form>
                            @elseif($item->status === 'resolved')
                                <form method="POST" action="{{ route('admin.items.reopen', $item) }}" class="min-w-48 space-y-1">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="reopen-reason-{{ $item->id }}">Reason for reopening</label>
                                    <input id="reopen-reason-{{ $item->id }}" name="reason" required minlength="5" maxlength="1000" placeholder="Reason for reopening" class="w-full border rounded px-2 py-1 text-xs">
                                    <button type="submit" class="text-amber-700 hover:underline text-xs font-semibold">
                                        Reopen
                                    </button>
                                </form>
                            @endif

                            <span class="text-gray-300">|</span>

                            <form method="POST" action="{{ route('admin.items.destroy', $item) }}" onsubmit="return confirm('Archive this item?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline text-xs font-semibold">
                                    Archive
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $items->links() }}
</div>
</x-layout>
