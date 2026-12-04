<x-layout>
    <div class="max-w-xl mx-auto bg-white p-8 rounded-xl shadow-sm border">
        <h1 class="text-2xl font-bold mb-6">Edit {{ $category->name }}</h1>

        <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-4">
            @method('PATCH')
            @include('categories._form', ['buttonText' => 'Save Changes'])
        </form>
    </div>
</x-layout>
