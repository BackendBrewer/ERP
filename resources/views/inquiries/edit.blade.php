<x-app-layout title="Edit Inquiry">
    <div class="max-w-4xl mx-auto">
        <div class="portal-panel p-8 transition-colors">
            
            <div class="portal-toolbar mb-6 border-b border-gray-100 dark:border-gray-800 pb-4">
                <h1 class="portal-heading">Edit Inquiry - {{ $inquiry->name }}</h1>
                <a href="{{ route('inquiries.index') }}" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">← Back to List</a>
            </div>

            <!-- Validation Errors -->
            @if($errors->any())
                <div class="mb-6 bg-red-50 dark:bg-red-950/60 border-l-4 border-red-500 text-red-700 dark:text-red-300 p-4 rounded shadow-sm">
                    <div class="font-bold mb-1">Please fix the following errors:</div>
                    <ul class="list-disc pl-5 text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            
            <form action="{{ route('inquiries.update', $inquiry->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                    
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Student Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $inquiry->name) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Father Name</label>
                        <input type="text" name="father_name" value="{{ old('father_name', $inquiry->father_name) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $inquiry->phone) }}" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Interested Class</label>
                        <select name="academic_class_id" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200">
                            <option value="">Select Class</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ old('academic_class_id', $inquiry->academic_class_id) == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Status</label>
                        <select name="status" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200">
                            <option value="Pending" {{ old('status', $inquiry->status) == 'Pending' ? 'selected' : '' }}>Pending</option>
                            <option value="Closed" {{ old('status', $inquiry->status) == 'Closed' ? 'selected' : '' }}>Closed</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Remarks / Details</label>
                        <textarea name="remarks" rows="3" class="w-full bg-gray-100 dark:bg-gray-800 border-transparent dark:border-gray-700 focus:border-gray-300 dark:focus:border-gray-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-0 rounded-md text-sm px-3 py-2.5 text-gray-700 dark:text-gray-200">{{ old('remarks', $inquiry->remarks) }}</textarea>
                    </div>

                </div>

                <div class="flex justify-end gap-3 mt-8">
                    <button type="submit" class="portal-action portal-action-primary font-medium px-8 py-2.5 transition duration-150">
                        Update Inquiry
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>