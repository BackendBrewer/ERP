@if(session('success'))
    <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">{{ session('success') }}</p>
@endif
@if($errors->any())
    <ul role="alert" class="mb-5 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
