<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Students List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Aapke component mein 'hidden' class hai, usay is page par show karne k liye: */
        #print-header { display: block !important; }

        @media print {
            /* Landscape mode set */
            @page { size: landscape; margin: 10mm; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            #print-header { display: block !important; }
        }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; font-size: 12px; }
        th { background-color: #f3f4f6; font-weight: bold; }
    </style>
</head>
<body class="bg-white text-black font-sans p-8">

    <!-- Print Controls (Will hide during print) -->
    <div class="mb-6 no-print flex justify-between items-center">
        <a href="{{ route('students.index') }}" class="text-blue-600 hover:underline font-bold">&larr; Back to Directory</a>
        <button onclick="window.print()" class="bg-blue-800 hover:bg-blue-900 text-white px-6 py-2 rounded shadow font-bold transition">Print Now</button>
    </div>

    <!-- YAHAN AAPKA COMPONENT LAGA DIYA HAI -->
    <x-print-header title="STUDENTS LIST" />

    <!-- Table -->
    <table>
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">Sr.</th>
                <th style="width: 10%">Roll No</th>
                <th style="width: 20%">Student Name</th>
                <th style="width: 20%">Father Name</th>
                <th style="width: 15%">Class & Section</th>
                <th style="width: 15%">Mobile</th>
                <th style="width: 15%; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $index => $student)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="font-bold">{{ $student->roll_number }}</td>
                    <td class="font-bold">{{ $student->name }}</td>
                    <td>{{ $student->father_name }}</td>
                    <td>
                        {{ $student->academicClass->name ?? 'N/A' }} 
                        @if($student->section) - {{ $student->section->name }} @endif
                    </td>
                    <td>{{ $student->mobile }}</td>
                    <td class="text-center">{{ $student->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-8 flex justify-between text-sm font-semibold">
        <div>Total Students: {{ $students->count() }}</div>
        <div>Printed On: {{ date('d M, Y h:i A') }}</div>
        <div>Principal Signature: _____________________</div>
    </div>

</body>
</html>