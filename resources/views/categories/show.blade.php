<x-layout>
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white p-6 rounded-xl border">
        <h1 class="text-2xl font-bold">{{ $category->name }}</h1>
        <p class="text-sm text-gray-600">Drop-off Office: {{ $category->office_location }}</p>
    </div>

    <div class="bg-white p-6 rounded-xl border">
        <h2 class="font-bold text-lg mb-3">Claims Reached Through This Category (HasManyThrough)</h2>
        @forelse($category->claims as $claim)
            <div class="border-b py-2 text-sm flex justify-between">
                <span><strong>{{ $claim->item->title }}</strong> claimed by {{ $claim->user->name }}</span>
                <span class="uppercase text-xs font-bold">{{ $claim->status }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No claims under this category yet.</p>
        @endforelse
    </div>
</div>
</x-layout>
