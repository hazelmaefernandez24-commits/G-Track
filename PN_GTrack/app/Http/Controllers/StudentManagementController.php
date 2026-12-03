<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\StudentAuth;
use App\Models\BatchClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentManagementController extends Controller
{
    private const CSV_HEADERS = [
        'first_name',
        'middle_initial',
        'last_name',
        'email',
        'class',
        'gender',
        'contact',
        'password',
    ];

    public function index()
    {
        $students = Student::all();
        $classes = BatchClass::orderBy('year', 'asc')->get();
        return view('admin.students.index', compact('students', 'classes'));
    }

    public function create()
    {
        $classes = BatchClass::orderBy('year', 'asc')->get();
        return view('admin.students.form', compact('classes'));
    }

    public function edit($id)
    {
        $student = Student::findOrFail($id);
        $classes = BatchClass::orderBy('year', 'asc')->get();

        return view('admin.students.form', compact('student', 'classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
            'middle_initial' => ['nullable', 'regex:/^[A-Za-z]+$/u', 'max:1'],
            'last_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
            'email' => 'required|email:rfc|unique:students,email',
            'class' => 'required|exists:student_classes,year',
            'gender' => 'required',
            'contact' => ['required', 'digits:11', 'regex:/^09\d{9}$/'],
            'password' => 'required|min:6|confirmed',
        ], [
            'first_name.regex' => 'First name must contain letters only.',
            'middle_initial.regex' => 'Middle initial must contain letters only.',
            'last_name.regex' => 'Last name must contain letters only.',
            'email.email' => 'Please enter a valid email address.',
            'contact.digits' => 'Contact number must be valid',
            'contact.regex' => 'Contact number must be valid',
           
        ]);

        $this->createStudentRecord($validated);

        return redirect()->route('students.index')->with('success', 'Student added successfully.');
    }

    public function importCsv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'students_csv' => ['required', 'file', 'max:5120'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('students.index')
                ->withErrors($validator)
                ->withInput();
        }

        $file = $request->file('students_csv');
        if (! in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true)) {
            return redirect()->route('students.index')
                ->withErrors(['students_csv' => 'Upload a CSV file with the required columns listed below.']);
        }

        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return redirect()->route('students.index')
                ->withErrors(['students_csv' => 'The uploaded CSV file could not be read.']);
        }

        $headers = fgetcsv($handle, 0, ',', '"', '');
        if ($headers === false) {
            fclose($handle);

            return redirect()->route('students.index')
                ->withErrors(['students_csv' => 'The CSV file is empty or missing its header row.']);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(static fn ($header) => strtolower(trim((string) $header)), $headers);

        if (
            count($headers) !== count(self::CSV_HEADERS)
            || count(array_unique($headers)) !== count(self::CSV_HEADERS)
            || array_diff(self::CSV_HEADERS, $headers)
        ) {
            fclose($handle);

            return redirect()->route('students.index')
                ->withErrors(['students_csv' => 'The CSV header must contain these columns exactly once: ' . implode(', ', self::CSV_HEADERS) . '.']);
        }

        $rows = [];
        $rowNumber = 1;
        while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rowNumber++;
            if (count(array_filter($values, static fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= 1000) {
                fclose($handle);

                return redirect()->route('students.index')
                    ->withErrors(['students_csv' => 'A CSV import can contain no more than 1,000 student rows. No students were imported.']);
            }

            $rows[] = [
                'row_number' => $rowNumber,
                'values' => $values,
            ];
        }
        fclose($handle);

        if ($rows === []) {
            return redirect()->route('students.index')
                ->withErrors(['students_csv' => 'The CSV file does not contain any student rows.']);
        }

        $imported = 0;
        $alreadyRegistered = 0;
        $alreadyRegisteredNames = [];
        $skippedRows = 0;
        $skippedIssues = [];
        $seenStudents = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            if (count($values) !== count($headers)) {
                $skippedRows++;
                $name = $this->nameFromCsvValues($headers, $values);
                $skippedIssues[$name][] = 'The number of values does not match the CSV header.';
                continue;
            }

            $data = array_combine($headers, $values);
            foreach (['first_name', 'middle_initial', 'last_name', 'email', 'class', 'gender', 'contact'] as $field) {
                $data[$field] = trim((string) ($data[$field] ?? ''));
            }
            $data['middle_initial'] = $data['middle_initial'] === '' ? null : $data['middle_initial'];

            $identityKeys = $this->studentIdentityKeys($data);
            $existingCsvStudentName = null;
            foreach ($identityKeys as $identityKey) {
                if (isset($seenStudents[$identityKey])) {
                    $existingCsvStudentName = $seenStudents[$identityKey];
                    break;
                }
            }
            $existingStudent = $existingCsvStudentName === null ? $this->findExistingStudent($data) : null;
            $duplicateStudent = $existingCsvStudentName !== null || $existingStudent !== null;
            if ($duplicateStudent) {
                $alreadyRegistered++;
                $duplicateName = $existingCsvStudentName ?? $existingStudent?->name ?? null;
                if ($duplicateName !== null && !in_array($duplicateName, $alreadyRegisteredNames, true)) {
                    $alreadyRegisteredNames[] = $duplicateName;
                }
                continue;
            }

            $validator = Validator::make($data, [
                'first_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
                'middle_initial' => ['nullable', 'regex:/^[A-Za-z]+$/u', 'max:1'],
                'last_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
                'email' => array_merge(
                    ['required', 'email:rfc'],
                    $duplicateStudent ? [] : ['unique:students,email', 'unique:student_auths,email']
                ),
                'class' => ['required', 'exists:student_classes,year'],
                'gender' => ['required', 'in:Male,Female'],
                'contact' => ['required', 'digits:11', 'regex:/^09\d{9}$/'],
                'password' => ['required', 'string', 'min:6'],
            ], [
                'first_name.required' => 'Enter the student\'s first name.',
                'first_name.regex' => 'The first name can only contain letters, spaces, apostrophes, hyphens, or periods.',
                'middle_initial.regex' => 'The middle initial can only contain letters.',
                'middle_initial.max' => 'The middle initial must be one letter or fewer.',
                'last_name.required' => 'Enter the student\'s last name.',
                'last_name.regex' => 'The last name can only contain letters, spaces, apostrophes, hyphens, or periods.',
                'email.required' => 'Enter an email address for the student.',
                'email.email' => 'Enter a valid email address for the student.',
                'email.unique' => 'This email address is already in use. Enter a different email address.',
                'class.required' => 'Choose a class for the student.',
                'class.exists' => 'The selected class does not exist. Choose a class listed in GTrack.',
                'gender.required' => 'Choose a gender for the student.',
                'gender.in' => 'Choose either Male or Female for the student\'s gender.',
                'contact.required' => 'Enter the student\'s contact number.',
                'contact.digits' => 'The contact number must contain exactly 11 digits.',
                'contact.regex' => 'Enter a valid Philippine mobile number starting with 09.',
                'password.required' => 'Enter a password for the student.',
                'password.min' => 'The student\'s password must be at least 6 characters long.',
            ]);

            $errors = $validator->errors()->all();
            if ($errors !== []) {
                $skippedRows++;
                $name = $this->formatStudentName($data);
                foreach (array_unique($errors) as $error) {
                    $skippedIssues[$name][] = $error;
                }
                continue;
            }

            $this->createStudentRecord($data);
            foreach ($identityKeys as $identityKey) {
                $seenStudents[$identityKey] = $this->formatStudentName($data);
            }
            $imported++;
        }

        $importSummary = [
            'imported' => $imported,
            'skipped' => $skippedRows + $alreadyRegistered,
            'already_registered' => $alreadyRegistered,
            'already_registered_names' => $alreadyRegisteredNames,
            'skipped_issues' => $skippedIssues,
        ];

        if ($imported === 0) {
            return redirect()->route('students.index')->with('csv_import', $importSummary);
        }

        return redirect()->route('students.index')
            ->with('success', "Successfully added {$imported} student(s).")
            ->with('csv_import', $importSummary);
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $request->validate([
            'first_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
            'middle_initial' => ['nullable', 'regex:/^[A-Za-z]+$/u', 'max:1'],
            'last_name' => ['required', 'regex:/^[A-Za-z .\'-]+$/u'],
            'email' => 'required|email:rfc|unique:students,email,' . $id,
            'class' => 'required|exists:student_classes,year',
            'gender' => 'required',
            'contact' => ['required', 'digits:11', 'regex:/^09\d{9}$/'],
            'current_password' => 'nullable|required_with:new_password|min:6',
            'new_password' => 'nullable|min:6|confirmed',
        ], [
            'first_name.regex' => 'First name must contain letters only.',
            'middle_initial.regex' => 'Middle initial must contain letters only.',
            'last_name.regex' => 'Last name must contain letters only.',
            'email.email' => 'Please enter a valid email address.',
           'contact.digits' => 'Contact number must be valid',
           'contact.regex' => 'Contact number must be valid',
        ]);

        if ($request->filled('new_password')) {
            if (! $request->filled('current_password')) {
                return redirect()->back()->withErrors(['current_password' => 'Current password is required to change password.'])->withInput();
            }

            $studentAuth = StudentAuth::where('student_id', $student->student_id)->first();
            if (! $studentAuth || ! Hash::check($request->current_password, $studentAuth->password)) {
                return redirect()->back()->withErrors(['current_password' => 'Current password is incorrect.'])->withInput();
            }
        }

        \DB::transaction(function () use ($request, $student) {
            $class = BatchClass::where('year', $request->class)->firstOrFail();

            $student->update(array_merge(
                $request->only(['email', 'gender', 'contact']),
                [
                    'student_class_id' => $class->id,
                    'first_name' => $request->first_name,
                    'middle_initial' => $request->middle_initial,
                    'last_name' => $request->last_name,
                ]
            ));

            if ($request->filled('new_password') || $student->wasChanged('email')) {
                $studentAuth = StudentAuth::where('student_id', $student->student_id)->first();
                if ($studentAuth) {
                    $updateData = [];
                    if ($request->filled('new_password')) $updateData['password'] = Hash::make($request->new_password);
                    if ($student->wasChanged('email')) $updateData['email'] = $student->email;
                    $studentAuth->update($updateData);
                } else {
                    StudentAuth::create([
                        'student_id' => $student->student_id,
                        'email' => $student->email,
                        'password' => Hash::make($request->new_password ?? 'password123'),
                    ]);
                }
            }
        });

        return redirect()->route('students.index')->with('success', 'Student updated successfully.');
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $student = Student::query()->lockForUpdate()->findOrFail($id);

            if (DB::table('emergency_alerts')->where('student_id', $student->id)->exists()) {
                throw ValidationException::withMessages([
                    'student' => 'This student cannot be deleted because emergency alerts are associated with their account.',
                ]);
            }

            StudentAuth::where('student_id', $student->student_id)->delete();
            $student->delete();
        });

        return redirect()->back()->with('success', 'Student deleted successfully.');
    }

    private function createStudentRecord(array $data): void
    {
        DB::transaction(function () use ($data) {
            $middleInitial = $data['middle_initial'] ?? null;
            $class = BatchClass::where('year', $data['class'])->lockForUpdate()->firstOrFail();

            $student = Student::create(array_merge(
                array_intersect_key($data, array_flip(['email', 'gender', 'contact'])),
                [
                    'student_id' => 'PENDING-' . Str::uuid(),
                    'student_class_id' => $class->id,
                    'first_name' => $data['first_name'],
                    'middle_initial' => $middleInitial,
                    'last_name' => $data['last_name'],
                ]
            ));

            $classCode = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $class->year) ?? '') ?: 'CLASS';
            $sequence = 1;
            do {
                $studentId = 'STU' . $classCode . str_pad((string) $sequence++, 3, '0', STR_PAD_LEFT);
            } while (Student::where('student_id', $studentId)->exists());

            $student->update(['student_id' => $studentId]);


            StudentAuth::create([
                'student_id' => $student->student_id,
                'email' => $student->email,
                'password' => Hash::make($data['password']),
            ]);
        });
    }

    private function studentIdentityKeys(array $data): array
    {
        if ($data['first_name'] === '' || $data['last_name'] === '') {
            return [];
        }

        return [
            'name:' . strtolower(implode('|', [
                $data['first_name'],
                $data['last_name'],
            ])),
        ];
    }

    private function findExistingStudent(array $data): ?Student
    {
        if ($data['first_name'] === '' || $data['last_name'] === '') {
            return null;
        }

        return Student::query()
            ->whereRaw('LOWER(TRIM(first_name)) = ?', [strtolower($data['first_name'])])
            ->whereRaw('LOWER(TRIM(last_name)) = ?', [strtolower($data['last_name'])])
            ->first();
    }

    private function formatStudentName(array $data): string
    {
        $name = trim(implode(' ', array_filter([
            $data['first_name'],
            $data['middle_initial'] ? $data['middle_initial'] . '.' : null,
            $data['last_name'],
        ])));

        return $name !== '' ? $name : 'Unnamed student';
    }

    private function nameFromCsvValues(array $headers, array $values): string
    {
        $data = array_combine($headers, array_pad(array_slice($values, 0, count($headers)), count($headers), ''));
        if ($data === false) {
            return 'Unnamed student';
        }

        return $this->formatStudentName([
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'middle_initial' => trim((string) ($data['middle_initial'] ?? '')),
            'last_name' => trim((string) ($data['last_name'] ?? '')),
        ]);
    }

    public function history($id)
    {
        $student = Student::findOrFail($id);
        $locations = $student->locations()->orderBy('recorded_at', 'desc')->get();
        $sosCount = \App\Models\SosAlert::where('status', '!=', 'resolved')->count();
        
        return view('history', compact('student', 'locations', 'sosCount'));
    }
}
