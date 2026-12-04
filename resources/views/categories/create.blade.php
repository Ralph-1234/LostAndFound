<x-layout>
    <div class="max-w-xl mx-auto bg-white p-8 rounded-xl shadow-sm border">
        <h1 class="text-2xl font-bold mb-6">Add a Category</h1>

        <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
            @include('categories._form', ['buttonText' => 'Create Category'])
        </form>
    </div>
</x-layout>
