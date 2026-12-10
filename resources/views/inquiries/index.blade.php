<x-app-layout title="Admission Inquiries">
    
    <!-- CSS specifically for Printing Layout -->
    <style>
        @media print {
            @page { size: landscape; margin: 15mm; }
            /* Hide Sidebar, Header, Navigation etc. */
            body * { visibility: hidden; }
            
            /* Show only the Print Area */
            #print-area, #print-area * { visibility: visible; }
            #print-area { position: absolute; left: 0; top: 0; width: 100%; }
            
            /* Hide non-printable elements inside print area (Action Buttons, Checkboxes) */
            .no-print { display: none !important; }
            .no-print-row { display: none !important; } /* For unchecked rows */
            
            /* Print Header Visibility */
            #print-header { display: block !important; }
            
            /* Clean up table borders for paper */
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            .bg-gray-50 { background-color: #f9fafb !important; -webkit-print-color-adjust: exact; }
        }
    </style>

    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-4 bg-green-50 dark:bg-green-950/60 border-l-4 border-green-500 text-green-700 dark:text-green-300 p-4 rounded shadow-sm no-print">
                {{ session('success') }}
            </div>
        @endif

        <div class="portal-toolbar mb-6 no-print">
            <h1 class="portal-heading">Admission Inquiries</h1>
            <div class="portal-toolbar-actions">
                <button type="button" onclick="printSelected()" class="portal-action portal-action-secondary font-medium px-4 py-2 text-sm transition">
                    🖨️ Print Selected
                </button>
                <a href="{{ route('inquiries.create') }}" class="portal-action portal-action-primary font-medium px-4 py-2 text-sm transition">
                    + New Inquiry
                </a>
            </div>
        </div>

        <form id="bulk-action-form" action="{{ route('inquiries.bulkDelete') }}" method="POST">
            @csrf
            
            <!-- Bulk Delete Button (Hidden by default, shown when checkboxes are selected) -->
            <div id="bulk-actions" class="portal-toolbar hidden mb-4 no-print p-3 bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-900 rounded-md">
                <span class="text-sm font-semibold text-red-700 dark:text-red-300"><span id="selected-count">0</span> inquiries selected</span>
                <button type="submit" onclick="return confirm('Are you sure you want to delete selected inquiries?');" class="portal-action portal-action-danger text-xs font-bold px-4 py-2">
                    Delete Selected
                </button>
            </div>

            <div id="print-area" tabindex="0" role="region" aria-label="Admission inquiries table" class="portal-table-scroll portal-panel overflow-x-auto w-full transition-colors">
                
                <!-- CUSTOM PRINT HEADER COMPONENT (DB Data + Right Logo + Black Bar) -->
                <x-print-header title="ADMISSION INQUIRIES" />

                <!-- INQUIRIES TABLE -->
                <table class="min-w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b-2 border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 text-gray-500 dark:text-gray-400 text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-4 w-10 no-print">
                                <input type="checkbox" id="select-all" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Student Name</th>
                            <th class="px-6 py-4">Contact</th>
                            <th class="px-6 py-4">Class</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 no-print text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($inquiries as $inq)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition border-b border-gray-50 dark:border-gray-800/60 inquiry-row">
                                <td class="px-4 py-4 no-print">
                                    <input type="checkbox" name="ids[]" value="{{ $inq->id }}" class="inquiry-checkbox rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                </td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $inq->created_at->format('d M, Y') }}</td>
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">{{ $inq->name }} <br> <span class="text-xs text-gray-500 dark:text-gray-400 font-normal">S/O: {{ $inq->father_name }}</span></td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $inq->phone }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $inq->academicClass->name ?? 'Not Specified' }}</td>
                                <td class="px-6 py-4">
                                    <span class="bg-yellow-100 dark:bg-yellow-950/60 text-yellow-800 dark:text-yellow-300 text-xs px-2 py-1 rounded font-medium border border-yellow-200 dark:border-yellow-900">{{ $inq->status }}</span>
                                </td>
                                <td class="px-6 py-4 flex items-center justify-end space-x-3 no-print">
                                    @if($inq->status !== 'Admitted' && auth()->user()->can('manage admissions'))
                                        <a href="{{ route('admission.create', ['inquiry_id' => $inq->id]) }}" class="text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300 bg-green-50 dark:bg-green-950/40 px-2 py-1 rounded text-xs border border-green-200 dark:border-green-900 font-bold">Convert</a>
                                    @endif
                                    <a href="{{ route('inquiries.edit', $inq->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 text-xs font-semibold">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500 dark:text-gray-400 no-print">No inquiries recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    <!-- JAVASCRIPT FOR SELECT ALL & PRINT -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('select-all');
            const checkboxes = document.querySelectorAll('.inquiry-checkbox');
            const bulkActions = document.getElementById('bulk-actions');
            const selectedCount = document.getElementById('selected-count');

            function updateBulkActionsVisibility() {
                const checkedCount = document.querySelectorAll('.inquiry-checkbox:checked').length;
                selectedCount.textContent = checkedCount;
                if (checkedCount > 0) {
                    bulkActions.classList.remove('hidden');
                } else {
                    bulkActions.classList.add('hidden');
                }
            }

            // Select All logic
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateBulkActionsVisibility();
            });

            // Individual checkbox logic
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    updateBulkActionsVisibility();
                    // Uncheck "Select All" if any individual is unchecked
                    if (!this.checked) selectAll.checked = false;
                    // Check "Select All" if all individuals are checked
                    if (document.querySelectorAll('.inquiry-checkbox:checked').length === checkboxes.length) {
                        selectAll.checked = true;
                    }
                });
            });
        });

        // Smart Print Logic
        function printSelected() {
            const checkboxes = document.querySelectorAll('.inquiry-checkbox');
            let hasSelection = false;

            // Chupke se un rows par class lagayen jo checked nahi hain
            checkboxes.forEach(cb => {
                const row = cb.closest('tr');
                if (!cb.checked) {
                    row.classList.add('no-print-row');
                } else {
                    row.classList.remove('no-print-row');
                    hasSelection = true;
                }
            });

            if(!hasSelection) {
                alert('Bhai, print karne ke liye kam az kam ek inquiry select karein!');
                // Clean up classes
                checkboxes.forEach(cb => cb.closest('tr').classList.remove('no-print-row'));
                return;
            }

            // Trigger Browser Print (Landscape CSS already set)
            window.print();

            // Print ho jane ke baad table ko wapas normal kar dein (1 second delay tak display masla na kare)
            setTimeout(() => {
                checkboxes.forEach(cb => {
                    cb.closest('tr').classList.remove('no-print-row');
                });
            }, 1000);
        }
    </script>
</x-app-layout>
