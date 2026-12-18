<x-app-layout :title="isset($student) ? 'Edit Student' : 'New Admission'">
    @php
        $backRoute = auth()->user()->can('view students') ? ($listRoute ?? 'students.index') : auth()->user()->dashboardRoute();
        $storeRoute = request()->routeIs('admission.create') ? 'admission.store' : 'students.store';
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => [
            'sections' => $class->sections->map->only(['id', 'name'])->all(),
            'groups' => $class->subjectGroups->map->only(['id', 'name'])->all(),
        ]])->all();
    @endphp
    <div class="min-w-0">
        
        <div class="portal-toolbar mb-6">
            <h1 class="portal-heading">
                {{ isset($student) ? 'Edit Student Details' : 'New Admission Form' }}
            </h1>
            <a href="{{ route($backRoute) }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">
                &larr; {{ auth()->user()->can('view students') ? 'Back to Student List' : 'Back to Dashboard' }}
            </a>
        </div>

        <x-admission-success />

        @if($errors->any())
            <ul role="alert" class="mb-5 list-disc rounded-lg border border-red-200 bg-red-50 py-3 pl-8 pr-4 text-sm text-red-600">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <div class="portal-panel p-8 transition-colors">
            
            <!-- Smart Form Route Logic -->
            <form action="{{ isset($student) ? route('students.update', $student->id) : route($storeRoute) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if(isset($student)) @method('PUT') @endif
                
                <!-- Inquiry ID Hidden Field (Agar inquiry se form bhara ja raha hai) -->
                @if(isset($inquiry))
                    <input type="hidden" name="inquiry_id" value="{{ $inquiry->id }}">
                @endif
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-x-6 gap-y-5">
                    
                    @isset($student)
                        <p class="md:col-span-2 self-center text-sm">Std. ID <strong class="ml-2 font-mono">{{ $student->roll_number }}</strong></p>
                    @endisset

                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1.5">RFID / Scanner Card ID (Optional)</label>
                        <input type="text" name="rfid_card_number" value="{{ old('rfid_card_number', $student->rfid_card_number ?? '') }}" placeholder="Click here and scan card..." class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <!-- ROW 1 -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Class <span class="text-red-500">*</span></label>
                        <select id="class_id" name="academic_class_id" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" data-tuition="{{ $class->defaultTuition() }}" @selected(old('academic_class_id', $student->academic_class_id ?? $inquiry->academic_class_id ?? '') == $class->id)>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Section</label>
                        <select id="section_id" name="section_id" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" data-selected="{{ old('section_id', $student->section_id ?? '') }}">
                            <option value="">Select Section</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Subject Group <span class="text-red-500">*</span></label>
                        <select id="group_id" name="subject_group_id" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required data-selected="{{ old('subject_group_id', $student->subject_group_id ?? '') }}">
                            <option value="">Select Class Group</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $student->name ?? $inquiry->name ?? '') }}" placeholder="Student Name" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

                    <!-- ROW 2 -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Father/ Guardian Name <span class="text-red-500">*</span></label>
                        <input type="text" name="father_name" value="{{ old('father_name', $student->father_name ?? $inquiry->father_name ?? '') }}" placeholder="Father Name" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">NIC / B Form <span class="text-red-500">*</span></label>
                        <input type="text" name="cnic_bform" value="{{ old('cnic_bform', $student->cnic_bform ?? '') }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Father Occupation</label>
                        <input type="text" name="father_occupation" value="{{ old('father_occupation', $student->father_occupation ?? '') }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Date Of Birth <span class="text-red-500">*</span></label>
                        <input type="date" name="dob" value="{{ old('dob', isset($student->dob) ? \Carbon\Carbon::parse($student->dob)->format('Y-m-d') : date('Y-m-d')) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

                    <!-- ROW 3 -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Gender <span class="text-red-500">*</span></label>
                        <select name="gender" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                            <option value="Male" {{ old('gender', $student->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ old('gender', $student->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Address</label>
                        <input type="text" name="address" value="{{ old('address', $student->address ?? '') }}" placeholder="Full Address" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <!-- ROW 4 -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Mobile <span class="text-red-500">*</span></label>
                        <input type="text" name="mobile" value="{{ old('mobile', $student->mobile ?? $inquiry->phone ?? '') }}" placeholder="Mobile No" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Res.Phone</label>
                        <input type="text" name="res_phone" value="{{ old('res_phone', $student->res_phone ?? '') }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Admission Fee</label>
                        <input type="number" id="admission_fee" name="admission_fee" min="0" max="99999999.99" step="0.01" value="{{ old('admission_fee', $student->admission_fee ?? '1000') }}" class="fee-input w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label for="tuition_fee" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Monthly Tuition Fee (PKR)</label>
                        <input type="number" id="tuition_fee" value="{{ $student->tuition_fee ?? '' }}" readonly aria-describedby="tuition-help" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                        <p id="tuition-help" class="mt-1 text-xs text-gray-600 dark:text-gray-300">Set by class. Use Fee Adjustment to reduce the admission total.</p>
                    </div>

                    <!-- ROW 5 -->
                    <div>
                        <label for="fee_adjustment" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Fee Adjustment (PKR)</label>
                        <input type="number" id="fee_adjustment" name="fee_adjustment" min="-99999999.99" max="99999999.99" step="0.01" value="{{ old('fee_adjustment', $student->fee_adjustment ?? '0') }}" class="fee-input w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Net Charges</label>
                        <input type="number" id="net_charges" step="0.01" value="{{ old('net_charges', $student->net_charges ?? '0') }}" readonly class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5 cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Admission Date</label>
                        <input type="date" name="admission_date" value="{{ old('admission_date', isset($student->admission_date) ? \Carbon\Carbon::parse($student->admission_date)->format('Y-m-d') : date('Y-m-d')) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Attendance Start Date</label>
                        <input type="date" name="attendance_start_date" value="{{ old('attendance_start_date', isset($student->attendance_start_date) ? \Carbon\Carbon::parse($student->attendance_start_date)->format('Y-m-d') : date('Y-m-d')) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <!-- Photo Upload -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1.5">Upload Profile Photo</label>
                        <input type="file" name="photo" accept="image/*" class="w-full text-sm text-gray-700 bg-gray-100 py-1.5 px-3 rounded-md">
                    </div>

                    <!-- Status (Only show when Editing) -->
                    @if(isset($student))
                    <div class="md:col-span-2" x-data="{ status: @js(old('status', $student->status)) }">
                        <label for="student-status" class="block text-xs font-medium text-gray-500 mb-1.5">Current Status</label>
                        <select id="student-status" name="status" x-model="status" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5 font-bold">
                            @foreach(['Active', 'Pass out', 'Struck off'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $student->status) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        <label x-show="status === 'Struck off'" class="mt-3 block text-sm">
                            Struck Off Reason (Optional)
                            <textarea name="struck_off_reason" :disabled="status !== 'Struck off'" maxlength="1000" rows="3" class="mt-1 block w-full">{{ old('struck_off_reason', $student->struck_off_reason) }}</textarea>
                        </label>
                    </div>
                    @endif
                </div>

                <!-- ACTION BUTTONS -->
                <div class="flex items-center gap-4 mt-10">
                    <button type="submit" class="portal-action portal-action-primary font-medium px-8 py-2.5 transition">
                        {{ isset($student) ? 'Update Student' : 'Save Admission' }}
                    </button>
                    <a href="{{ route($backRoute) }}" class="portal-action portal-action-secondary font-medium px-8 py-2.5 transition">Cancel</a>
                </div>

            </form>
            @isset($student)
                @can('delete students')
                    <form method="POST" action="{{ route('students.forceDestroy', $student) }}" class="mt-6 border-t border-red-900/40 pt-5"
                        onsubmit="return confirm('Permanently delete this student and their attendance, marks, and leave records? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="portal-action portal-action-danger px-4 py-2 text-sm">Permanently Delete Student</button>
                    </form>
                @endcan
            @endisset
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            const classSelect = document.getElementById('class_id');
            const sectionSelect = document.getElementById('section_id');
            const groupSelect = document.getElementById('group_id');
            const tuition = document.getElementById('tuition_fee');
            const originalClass = @js((string) ($student->academic_class_id ?? ''));
            const originalTuition = tuition.value;
            const netCharges = document.getElementById('net_charges');

            function refreshTuition() {
                tuition.value = classSelect.value === originalClass
                    ? originalTuition
                    : (classSelect.selectedOptions[0]?.dataset.tuition ?? '');
                calculateNetCharges();
            }

            const classOptions = @js($classOptions);
            function updateOptions(restoreSelection = false) {
                const options = classOptions[classSelect.value];
                for (const [select, placeholder, items] of [
                    [sectionSelect, 'Select Section', options?.sections ?? []],
                    [groupSelect, 'Select Class Group', options?.groups ?? []],
                ]) {
                    const selected = restoreSelection ? select.dataset.selected : '';
                    const fragment = document.createDocumentFragment();
                    fragment.append(new Option(placeholder, ''));
                    for (const option of items) {
                        fragment.append(new Option(option.name, option.id, false, selected === String(option.id)));
                    }
                    select.replaceChildren(fragment);
                }
                refreshTuition();
            }
            classSelect.addEventListener('change', () => updateOptions());

            // 2. FEE CALCULATION LOGIC
            const inputs = document.querySelectorAll('.fee-input');

            function calculateNetCharges() {
                let adm = parseFloat(document.getElementById('admission_fee').value) || 0;
                let fee = parseFloat(document.getElementById('tuition_fee').value) || 0;
                let adj = parseFloat(document.getElementById('fee_adjustment').value) || 0;
                
                let net = adm + (fee - adj);
                netCharges.value = Math.max(0, net).toFixed(2);
            }

            inputs.forEach(input => {
                input.addEventListener('input', calculateNetCharges);
            });
            
            updateOptions(true);
        });
    </script>
</x-app-layout>
