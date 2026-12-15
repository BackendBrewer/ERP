@if(session()->has('success_roll'))
    <dialog x-data x-init="$el.showModal()" aria-labelledby="admission-success-title"
        class="portal-panel m-auto w-[calc(100%-2rem)] max-w-sm p-6 text-gray-100 backdrop:bg-black/70">
        <h2 id="admission-success-title" class="text-lg font-semibold">Admission saved</h2>
        <p class="mt-3 text-sm">Std. ID</p>
        <p class="mt-1 font-mono text-3xl font-bold tracking-wider">{{ session('success_roll') }}</p>
        <form method="dialog" class="mt-5">
            <button type="submit" class="portal-action portal-action-primary px-4 py-2" autofocus>Done</button>
        </form>
    </dialog>
@endif
