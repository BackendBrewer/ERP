<x-app-layout :title="isset($student) ? 'Edit Student' : 'New Admission'">
    @php
        $backRoute = auth()->user()->can('view students') ? 'students.index' : auth()->user()->dashboardRoute();
        $storeRoute = request()->routeIs('admission.create') ? 'admission.store' : 'students.store';
    @endphp
    <div class="min-w-0">
        
        <div class="portal-toolbar mb-6">
            <h1 class="portal-heading">
                {{ isset($student) ? 'Edit Student Details' : 'New Admission Form' }}
            </h1>
            <a href="{{ route($backRoute) }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">
                &larr; {{ $backRoute === 'students.index' ? 'Back to Directory' : 'Back to Dashboard' }}
            </a>
        </div>

        @if(session('success_roll'))
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm">
                {{ session('success_roll') }}
            </div>
        @endif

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
                    
                    <!-- NEW: System Information (Roll No & Scanner Card) -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1.5">Roll Number <span class="text-red-500">*</span></label>
                        <input type="text" name="roll_number" value="{{ old('roll_number', $student->roll_number ?? '') }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5" required>
                    </div>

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
                                <option value="{{ $class->id }}" {{ old('academic_class_id', $student->academic_class_id ?? $inquiry->academic_class_id ?? '') == $class->id ? 'selected' : '' }}>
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
                        <input type="number" id="admission_fee" name="admission_fee" value="{{ old('admission_fee', $student->admission_fee ?? '1000') }}" class="fee-input w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Monthly Tuition Fee</label>
                        <input type="number" id="tuition_fee" name="tuition_fee" value="{{ old('tuition_fee', $student->tuition_fee ?? '0') }}" readonly class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5 cursor-not-allowed">
                    </div>

                    <!-- ROW 5 -->
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Fee Adjustment</label>
                        <input type="number" id="fee_adjustment" name="fee_adjustment" value="{{ old('fee_adjustment', $student->fee_adjustment ?? '0') }}" class="fee-input w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Net Charges</label>
                        <input type="number" id="net_charges" name="net_charges" value="{{ old('net_charges', $student->net_charges ?? '0') }}" readonly class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5 cursor-not-allowed">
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
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1.5">Current Status</label>
                        <select name="status" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent rounded-md text-sm px-3 py-2.5 font-bold">
                            <option value="Active" {{ $student->status == 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="Pass out" {{ $student->status == 'Pass out' ? 'selected' : '' }}>Pass out</option>
                            <option value="Struck off" {{ $student->status == 'Struck off' ? 'selected' : '' }}>Struck off</option>
                        </select>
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
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            const classSelect = document.getElementById('class_id');
            const sectionSelect = document.getElementById('section_id');
            const groupSelect = document.getElementById('group_id');
            const feeInput = document.getElementById('tuition_fee');
            
            // 1. AJAX CALL ON CLASS CHANGE
            classSelect.addEventListener('change', function() {
                let classId = this.value;
                if(!classId) return;

                // API se data load ho raha h
                fetch(@js(route('admission.class-data', ['id' => '__class__'])).replace('__class__', encodeURIComponent(classId)))
                    .then(response => response.json())
                    .then(data => {
                        // Populate Sections
                        sectionSelect.innerHTML = '<option value="">Select Section</option>';
                        data.sections.forEach(sec => {
                            let selected = (sectionSelect.dataset.selected == sec.id) ? 'selected' : '';
                            sectionSelect.innerHTML += `<option value="${sec.id}" ${selected}>${sec.name}</option>`;
                        });

                        // Populate Groups
                        groupSelect.innerHTML = '<option value="">Select Class Group</option>';
                        data.groups.forEach(grp => {
                            let selected = (groupSelect.dataset.selected == grp.id) ? 'selected' : '';
                            groupSelect.innerHTML += `<option value="${grp.id}" ${selected}>${grp.name}</option>`;
                        });

                        // Set Monthly Fee (if it's a new admission)
                        @if(!isset($student))
                            feeInput.value = data.defaultFee;
                            calculateNetCharges();
                        @endif
                    });
            });

            // Auto-trigger AJAX call if class is already selected (For Edit Mode)
            if(classSelect.value) {
                classSelect.dispatchEvent(new Event('change'));
            }

            // 2. FEE CALCULATION LOGIC
            const inputs = document.querySelectorAll('.fee-input');
            const netCharges = document.getElementById('net_charges');

            function calculateNetCharges() {
                let adm = parseFloat(document.getElementById('admission_fee').value) || 0;
                let fee = parseFloat(document.getElementById('tuition_fee').value) || 0;
                let adj = parseFloat(document.getElementById('fee_adjustment').value) || 0;
                
                let net = adm + (fee - adj);
                netCharges.value = net < 0 ? 0 : net; 
            }

            inputs.forEach(input => {
                input.addEventListener('input', calculateNetCharges);
            });
            
            // Initial call
            calculateNetCharges();
        });
    </script>
</x-app-layout>
