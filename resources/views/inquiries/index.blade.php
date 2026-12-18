<x-app-layout title="Admission Inquiries">
    

    <div class="min-w-0">
        
        @if(session('success'))
            <div class="mb-4 bg-green-50 dark:bg-green-950/60 border-l-4 border-green-500 text-green-700 dark:text-green-300 p-4 rounded shadow-sm no-print">
                {{ session('success') }}
            </div>
        @endif

        <div class="portal-toolbar mb-6 no-print">
            <h1 class="portal-heading">Admission Inquiries</h1>
            <div class="portal-toolbar-actions">
                @if(auth()->user()->can('send communication sms') && app(\App\Services\CommunicationAudience::class)->canTargetSpecialAudience(auth()->user(), 'inquiries'))
                    <a href="{{ route('communication.index', ['audience' => 'inquiries']) }}#compose" class="portal-action portal-action-secondary px-4 py-2 text-sm">SMS pending inquiries</a>
                @endif
                <button type="button" onclick="previewSelected()" class="portal-action portal-action-secondary font-medium px-4 py-2 text-sm transition">
                    Preview Selected for Print
                </button>
                @canany(['manage inquiries', 'manage admissions'])
                <a href="{{ route('inquiries.create') }}" class="portal-action portal-action-primary font-medium px-4 py-2 text-sm transition">
                    + New Inquiry
                </a>
                @endcanany
            </div>
        </div>

        <form id="inquiry-preview-form" method="POST" action="{{ route('inquiries.print', ['pdf' => 1]) }}" target="_blank" hidden>
            @csrf
            <input type="hidden" name="ids">
        </form>
        <form id="bulk-action-form" action="{{ route('inquiries.bulkDelete') }}" method="POST">
            @csrf
            <div id="print-area" tabindex="0" role="region" aria-label="Admission inquiries table" class="portal-table-scroll portal-panel overflow-x-auto w-full transition-colors">


                <!-- INQUIRIES TABLE -->
                <table class="min-w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b-2 border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-950 text-gray-500 dark:text-gray-400 text-xs font-semibold">
                        <tr>
                            <th class="px-4 py-4 w-10 no-print">
                                <input type="checkbox" id="select-all" aria-label="Select all inquiries on this page" @disabled($inquiries->isEmpty()) class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Student Name</th>
                            <th class="px-6 py-4">Contact</th>
                            <th class="px-6 py-4">Class</th>
                            <th class="px-6 py-4">Status</th>
                            <th scope="col" class="px-6 py-4 no-print text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <span>Actions</span>
                                    @can('manage inquiries')
                                        <div id="bulk-actions" hidden>
                                            <button type="submit" id="delete-selected" class="portal-action portal-action-danger text-xs font-bold normal-case px-3 py-1.5">
                                                Delete Selected
                                            </button>
                                        </div>
                                    @endcan
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($inquiries as $inq)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition border-b border-gray-50 dark:border-gray-800/60 inquiry-row">
                                <td class="px-4 py-4 no-print">
                                    <input type="checkbox" name="ids[]" value="{{ $inq->id }}" aria-label="Select inquiry for {{ $inq->name }}" class="inquiry-checkbox rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-blue-600 focus:ring-blue-500 cursor-pointer">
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
                                    @canany(['manage inquiries', 'manage admissions'])
                                        <a href="{{ route('inquiries.edit', $inq->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 text-xs font-semibold">Edit</a>
                                    @endcanany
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
        <div class="mt-4">{{ $inquiries->links() }}</div>
    </div>

    <!-- JAVASCRIPT FOR SELECT ALL & PRINT -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('select-all');
            const checkboxes = Array.from(document.querySelectorAll('.inquiry-checkbox'));
            const bulkActions = document.getElementById('bulk-actions');
            const deleteSelected = document.getElementById('delete-selected');

            function updateSelection() {
                const checkedCount = checkboxes.filter(box => box.checked).length;
                selectAll.checked = checkedCount > 0 && checkedCount === checkboxes.length;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
                if (bulkActions) {
                    bulkActions.hidden = checkedCount === 0;
                    deleteSelected.textContent = checkedCount ? `Delete Selected (${checkedCount})` : 'Delete Selected';
                }
            }

            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateSelection();
            });
            checkboxes.forEach(cb => cb.addEventListener('change', updateSelection));
            document.getElementById('bulk-action-form').addEventListener('submit', function(event) {
                if (!deleteSelected || !checkboxes.some(box => box.checked) || !confirm('Delete the selected inquiries?')) {
                    event.preventDefault();
                }
            });
            updateSelection();
        });

        function previewSelected() {
            const ids = Array.from(document.querySelectorAll('.inquiry-checkbox:checked'), input => input.value);
            if (!ids.length) {
                alert('Select at least one inquiry to preview.');
                return;
            }
            const preview = document.getElementById('inquiry-preview-form');
            preview.elements.ids.value = ids.join(',');
            preview.submit();
        }
    </script>
</x-app-layout>
