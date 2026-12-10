@props(['title' => 'REPORT'])

@php
    // Database se current logged-in user ki academy ka sara data fetch ho raha hai
    $academy = auth()->user()->academy;
@endphp

<div id="print-header" class="hidden w-full mb-6 pt-2">
    
    <!-- Top Section: Logo (Left) + Academy Info (Center) -->
    <div class="flex justify-center items-center gap-6">
        
        <!-- Logo -->
        <div class="flex-shrink-0">
            @if($academy && $academy->logo)
                <img src="{{ asset('storage/' . $academy->logo) }}" alt="Logo" class="w-24 h-24 rounded-full object-cover border-2 border-gray-300">
            @else
                <!-- Agar DB mein logo na ho toh fallback -->
                <div class="w-24 h-24 border-2 border-gray-800 rounded-full flex items-center justify-center text-xs font-bold text-center">LOGO</div>
            @endif
        </div>

        <!-- Center Data (Name, Address, Phone from DB) -->
        <div class="text-center">
            <h1 class="text-xl font-bold uppercase tracking-tight inline-block border-b-[1.5px] border-black pb-0.5" style="font-family: Arial, sans-serif;">
                {{ $academy->name ?? 'ACADEMY NAME NOT SET' }}
            </h1>
            <p class="text-[15px] text-gray-900 mt-2 leading-tight">
                {{ $academy->address ?? 'Academy Address Not Set' }}
            </p>
            <p class="text-[15px] text-gray-900 mt-1 leading-tight">
                {{ $academy->contact ?? 'Phone Not Set' }}
            </p>
        </div>
        
    </div>

    <!-- Full Width Black Title Bar -->
    <div class="w-full text-center py-1.5 mt-5 text-white font-bold uppercase text-lg tracking-widest" 
         style="background-color: #000 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
        {{ $title }}
    </div>
</div>