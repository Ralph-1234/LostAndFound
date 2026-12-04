<x-layout>
<div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-sm border">
    <h1 class="text-2xl font-bold mb-6">Edit Item: {{ $item->title }}</h1>
    <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data" class="space-y-4">
        @method('PATCH')
        @include('items._form', ['buttonText' => 'Update Item'])
    </form>
</div>
</x-layout>
