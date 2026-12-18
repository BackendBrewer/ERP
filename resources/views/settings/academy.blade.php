<x-app-layout title="Academy Settings">
    <div class="max-w-5xl mx-auto">
        
        @if(session('success'))
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        <h1 class="portal-heading">Academy Settings & Location</h1>

        @include('settings.whatsapp')

        <form action="{{ route('settings.academy.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Block 1: Academy Level Staff Timings -->
            <div class="portal-panel p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b pb-2">Default Staff Shift Timings</h3>
                <p class="text-xs text-gray-500 mb-4">Yeh timing un tamaam staff members par lagu hogi jinki apni personal shift timing set nahi hai.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Staff Default IN Time</label>
                        <input type="time" name="default_staff_in_time" value="{{ $academy->default_staff_in_time ? \Carbon\Carbon::parse($academy->default_staff_in_time)->format('H:i') : '' }}" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Staff Default OUT Time</label>
                        <input type="time" name="default_staff_out_time" value="{{ $academy->default_staff_out_time ? \Carbon\Carbon::parse($academy->default_staff_out_time)->format('H:i') : '' }}" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                    </div>
                </div>
            </div>

            <!-- Block 2: Geofencing & Location -->
            <div class="portal-panel p-6">
                <div class="portal-toolbar mb-4 border-b pb-2">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Geofencing (Location Boundaries)</h3>
                    <button type="button" onclick="getLocation()" class="portal-action portal-action-secondary text-xs font-bold px-3 py-1.5 transition">
                        📍 Auto-Detect Current Location
                    </button>
                </div>
                <p class="text-xs text-gray-500 mb-4">Staff agar academy ke allowed radius se baahir se attendance lagayega toh system usko block ya flag kar dega.</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Puranay code ko is se replace karein -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Latitude</label>
                        <input type="text" id="latitude" name="latitude" value="{{ $academy->latitude }}" placeholder="e.g. 31.5204" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Longitude</label>
                        <input type="text" id="longitude" name="longitude" value="{{ $academy->longitude }}" placeholder="e.g. 74.3587" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Allowed Radius (Meters)</label>
                        <input type="number" name="allowed_radius" value="{{ $academy->allowed_radius ?? 100 }}" class="w-full bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                        <p class="text-[10px] text-gray-400 mt-1">Kitne meter ke gheray mein haziri lag sakti hai.</p>
                    </div>
                </div>
                <p id="geo-status" class="text-xs font-bold text-green-600 mt-2 hidden">Location fetched successfully!</p>
            </div>

            <!-- Block 3: Principal Settings -->
            <div class="portal-panel p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 border-b pb-2">Principal / Admin Status</h3>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Is Principal an Employee?</label>
                    <select name="principal_is_employee" class="w-full md:w-1/2 bg-gray-50 dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-md">
                        <option value="1" {{ $academy->principal_is_employee ? 'selected' : '' }}>Yes, Principal is an Employee (Requires Attendance)</option>
                        <option value="0" {{ !$academy->principal_is_employee ? 'selected' : '' }}>No, Principal is the Owner (No Attendance Required)</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="portal-action portal-action-primary font-bold px-8 py-3 transition">
                    Save Academy Settings
                </button>
            </div>
        </form>
    </div>

    <script>
        function getLocation() {
            if (navigator.geolocation) {
                document.getElementById('geo-status').innerText = "Fetching location...";
                document.getElementById('geo-status').classList.remove('hidden', 'text-green-600');
                document.getElementById('geo-status').classList.add('text-blue-600');

                navigator.geolocation.getCurrentPosition(showPosition, showError);
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }

        function showPosition(position) {
            document.getElementById('latitude').value = position.coords.latitude;
            document.getElementById('longitude').value = position.coords.longitude;
            
            document.getElementById('geo-status').innerText = "Location fetched successfully!";
            document.getElementById('geo-status').classList.remove('text-blue-600');
            document.getElementById('geo-status').classList.add('text-green-600');
        }

        function showError(error) {
            alert("Error fetching location. Please ensure location services are enabled.");
        }
    </script>
</x-app-layout>
