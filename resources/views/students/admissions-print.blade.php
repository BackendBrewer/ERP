<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex,nofollow">
    <title>Admissions by date</title>
    <style>table{border-collapse:collapse;width:100%} th,td{border:1px solid #929ba0;padding:5px;text-align:left} th{background:#edf2f3}</style>
</head>
<body>
    <h1>{{ $academy->name }}: Admissions by date</h1>
    <p>{{ $input['from'] }} to {{ $input['to'] }} | {{ $students->count() }} record(s)</p>
    <table>@include('students.admissions-report-rows')</table>
</body>
</html>
