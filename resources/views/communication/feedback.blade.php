@if(session('success'))<p class="portal-panel mb-4 p-4" role="status">{{ session('success') }}</p>@endif
@if($errors->any())
    <ul class="portal-panel mb-4 list-disc space-y-1 p-4 pl-8 text-red-600 dark:text-red-300" role="alert">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
@endif
