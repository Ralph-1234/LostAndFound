
<x-layout>
<div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-sm border">
    <h1 class="text-2xl font-bold mb-6">Submit Item Report</h1>
    <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data" class="space-y-4">
        @include('items._form', ['buttonText' => 'Submit Report'])
    </form>
</div>
</x-layout>
