<x-app-layout title="Student Profile">
    <div class="min-w-0">
        
        <div class="portal-toolbar mb-6">
            <h1 class="portal-heading">Student Profile</h1>
            <div class="portal-toolbar-actions">
                <a href="{{ route($listRoute) }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">&larr; Back to Student List</a>
                @if($student->status === 'Active')
                    <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('students.id-cards', $student->id) }}">Print student ID card</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Left Column: Identity Card -->
            <div class="md:col-span-1 space-y-6">
                <div class="portal-panel p-6 text-center">
                    <!-- Photo -->
                    <div class="h-32 w-32 rounded-full mx-auto mb-4 border-4 border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-100 flex items-center justify-center">
                        @if($student->photo)
                            <img src="{{ route('photos.students', $student->id) }}" alt="{{ $student->name }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-4xl font-bold text-gray-400">{{ strtoupper(substr($student->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white uppercase">{{ $student->name }}</h3>
                    <p class="text-sm text-gray-500 font-medium mt-1">Std. ID <span class="text-gray-900 dark:text-gray-200 font-bold">{{ $student->roll_number }}</span></p>
                    
                    <div class="mt-4">
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                            {{ $student->status == 'Active' ? 'bg-green-100 text-green-700' : ($student->status == 'Pass out' ? 'bg-blue-100 text-blue-700' : 'bg-red-100 text-red-700') }}">
                            {{ $student->status }}
                        </span>
                        @if($student->status === 'Struck off' && filled($student->struck_off_reason))
                            <p class="mt-2 whitespace-pre-line text-sm"><strong>Struck Off Reason</strong><br>{{ $student->struck_off_reason }}</p>
                        @endif
                    </div>

                    <div class="mt-6 border-t border-gray-100 dark:border-gray-800 pt-4 text-left">
                        <div class="text-sm mb-2"><span class="text-gray-500 block text-xs">Father Name:</span> <span class="font-bold text-gray-800 dark:text-gray-200">{{ $student->father_name }}</span></div>
                        <div class="text-sm mb-2"><span class="text-gray-500 block text-xs">Mobile:</span> <span class="font-bold text-gray-800 dark:text-gray-200">{{ $student->mobile }}</span></div>
                        <div class="text-sm mb-2"><span class="text-gray-500 block text-xs">B-Form/CNIC:</span> <span class="font-bold text-gray-800 dark:text-gray-200">{{ $student->cnic_bform ?? 'N/A' }}</span></div>
                        <div class="text-sm"><span class="text-gray-500 block text-xs">Address:</span> <span class="font-bold text-gray-800 dark:text-gray-200">{{ $student->address ?? 'N/A' }}</span></div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Details & Actions -->
            <div class="md:col-span-2 space-y-6">
                
                <!-- Academic Information -->
                <div class="portal-panel p-6">
                    <div class="portal-toolbar border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        <h4 class="font-bold text-gray-800 dark:text-white text-lg">Academic Information</h4>
                        @can('edit students')
                            <a href="{{ route('students.edit', $student->id) }}" class="text-blue-600 text-sm font-semibold hover:underline">Edit Info</a>
                        @endcan
                    </div>
                    
                    <div class="grid grid-cols-2 gap-y-4 gap-x-6">
                        <div>
                            <span class="block text-xs text-gray-500 uppercase tracking-wider">Class Assigned</span>
                            <span class="font-bold text-gray-900 dark:text-gray-100 text-lg">{{ $student->academicClass->name ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-gray-500 uppercase tracking-wider">Section</span>
                            <span class="font-bold text-gray-900 dark:text-gray-100 text-lg">{{ $student->section->name ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-gray-500 uppercase tracking-wider">Subject Group</span>
                            <span class="font-bold text-blue-600 dark:text-blue-400">{{ $student->subjectGroup->name ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="block text-xs text-gray-500 uppercase tracking-wider">RFID Card Scanned ID</span>
                            <span class="font-mono bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded text-sm">{{ $student->rfid_card_number ?? 'Not Assigned' }}</span>
                        </div>
                    </div>
                </div>

                <section class="portal-panel p-6" aria-labelledby="enrollment-history">
                    <h2 id="enrollment-history" class="mb-3 text-lg font-semibold">Enrollment history</h2>
                    <ul class="space-y-2">
                        @forelse($enrollmentHistory as $placement)
                            <li>
                                <b>{{ $placement->session_name }}</b> · {{ $placement->class_name }}{{ $placement->section_name ? ' / '.$placement->section_name : '' }}
                                <span class="block text-sm">{{ substr($placement->started_at, 0, 10) }} to {{ $placement->ended_at ? substr($placement->ended_at, 0, 10) : 'present' }}</span>
                            </li>
                        @empty
                            <li>No placement history has been recorded yet.</li>
                        @endforelse
                    </ul>
                    <div class="mt-3">{{ $enrollmentHistory->links() }}</div>
                </section>

                <!-- Fees Overview -->
                <div class="portal-panel p-6">
                    <h4 class="font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 text-lg">Fee & Administration</h4>
                    
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                        <div class="portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                            <span class="block text-xs text-gray-500">Admission Fee</span>
                            <span class="font-bold text-gray-900 dark:text-gray-100">Rs {{ number_format($student->admission_fee, 0) }}</span>
                        </div>
                        <div class="portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                            <span class="block text-xs text-gray-500">Monthly Fee</span>
                            <span class="font-bold text-blue-600">Rs {{ number_format($student->tuition_fee, 0) }}</span>
                        </div>
                        <div class="portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                            <span class="block text-xs text-gray-500">Date of Joining</span>
                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ \Carbon\Carbon::parse($student->admission_date)->format('d M, Y') }}</span>
                        </div>
                        <div class="portal-inset p-3 rounded border border-gray-100 dark:border-gray-700">
                            <span class="block text-xs text-gray-500">Gender</span>
                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ $student->gender }}</span>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</x-app-layout>
