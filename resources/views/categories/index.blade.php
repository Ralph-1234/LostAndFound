<x-layout>
    <div class="max-w-4xl mx-auto px-4 py-10 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Categories</h1>
                <p class="mt-1 text-gray-600">Where each kind of item is handed in, and how much is on record.</p>
            </div>
            @auth
                @if(auth()->user()->is_admin)
                    <a href="{{ route('categories.create') }}"
                       class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-emerald-700">
                        Add Category
                    </a>
                @endif
            @endauth
        </div>

        <div class="bg-white rounded-xl shadow overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="p-4">Category</th>
                        <th class="p-4">Drop-off Office</th>
                        <th class="p-4">Items</th>
                        <th class="p-4">Claims</th>
                        <th class="p-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($categories as $category)
                        <tr>
                            <td class="p-4 font-semibold text-gray-900">
                                <a href="{{ route('categories.show', $category) }}" class="hover:underline">{{ $category->name }}</a>
                            </td>
                            <td class="p-4 text-gray-600">{{ $category->office_location }}</td>
                            <td class="p-4 text-gray-600">{{ $category->items_count }}</td>
                            <td class="p-4 text-gray-600">{{ $category->claims_count }}</td>
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('categories.claims', $category) }}" class="text-xs text-emerald-700 hover:underline">Claims</a>
                                    @auth
                                        @if(auth()->user()->is_admin)
                                            <a href="{{ route('categories.edit', $category) }}" class="text-xs text-gray-700 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                                  onsubmit="return confirm('Delete {{ $category->name }}? Items in it will be left without a category.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-700 hover:underline">Delete</button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-gray-500">No categories yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $categories->links() }}</div>
    </div>
</x-layout>
