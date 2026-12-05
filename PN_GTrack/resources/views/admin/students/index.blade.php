@extends('layouts.app')

@section('title', 'Student Management')
@section('subtitle', 'Manage student records and information')

@push('styles')
<style>
    .student-mgmt-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        padding: 24px;
        margin-bottom: 20px;
        border: 1px solid var(--border-color);
    }
    .btn {
        padding: 8px 16px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        font-size: 14px;
    }
    .btn-primary { background: var(--sidebar-active); background-color: #22bbea; color: #fff; }
    .btn-success { background: var(--online); color: #fff; }
    .btn-danger { background: var(--offline); color: #fff; }
    .table-container { overflow-x: auto; }
    .student-list-controls {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 20px;
    }
    .student-list-filter {
        min-width: 140px;
        padding: 8px 36px 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        color: var(--text-main);
        background-color: #fff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 14px;
        font-size: 13px;
        outline: none;
    }
    .student-list-filter[type="search"] {
        min-width: 190px;
    }
    button.student-list-filter,
    select.student-list-filter {
        appearance: none;
        cursor: pointer;
    }
    .student-class-filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--text-muted);
    }
    .student-count-badge {
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        background: #f8fafc;
        color: var(--text-main);
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }
    .student-management-pagination {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 16px;
        color: var(--text-muted);
        font-size: 13px;
    }
    .student-management-pagination-button {
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        background: #fff;
        color: var(--text-main);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .student-management-pagination-button:disabled {
        cursor: not-allowed;
        opacity: 0.5;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    th {
        text-align: left;
        padding: 12px;
        border-bottom: 2px solid var(--border-color);
        color: var(--text-muted);
        font-size: 12px;
        text-transform: uppercase;
    }
    td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        font-size: 14px;
    }
    .custom-modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
    }
    .custom-modal-content {
        background-color: #fff;
        padding: 24px;
        border-radius: 16px;
        width: 400px;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
        margin: 0;
    }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; margin-bottom: 4px; font-size: 13px; font-weight: 600; }
    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        font-size: 14px;
        box-sizing: border-box;
    }
    .alert {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 14px;
    }
    .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
    .alert-danger { background: #fee2e2; color: #991b1b; }
    .management-success-alert {
        width: 100%;
        box-sizing: border-box;
        margin: 0 0 16px;
        padding: 12px 16px;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        background: #dcfce7;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
        color: #166534;
        font-size: 14px;
    }
    @media (max-width: 700px) {
        .student-list-controls {
            justify-content: flex-start;
        }
        .student-list-filter[type="search"] {
            flex: 1 1 100%;
        }
    }
</style>
@endpush

@section('content')
    @php
        $addStudentErrorFields = ['first_name', 'middle_initial', 'last_name', 'email', 'class', 'gender', 'contact', 'password'];
        $hasAddStudentErrors = $errors->hasAny($addStudentErrorFields) && old('_method') !== 'PUT';
    @endphp
    <div style="max-width: 1200px;">
        @if(session('csv_import.imported'))
            <div class="alert management-success-alert" role="status" aria-live="polite">
                CSV upload completed. Successfully added {{ session('csv_import.imported') }} student(s).
            </div>
        @elseif(session('success') && !session('csv_import'))
            <div class="alert management-success-alert" role="status" aria-live="polite">{{ session('success') }}</div>
        @endif
        @if(session('csv_import.skipped'))
            <div class="alert alert-danger" role="alert">
                @if(session('csv_import.already_registered'))
                    {{ session('csv_import.already_registered') }} {{ session('csv_import.already_registered') === 1 ? 'student is' : 'students are' }} already registered.
                @endif
                @if(session('csv_import.already_registered_names'))
                    <ul style="margin:8px 0 0; padding-left:20px;">
                        @foreach(session('csv_import.already_registered_names') as $studentName)
                            <li>{{ $studentName }} is already registered.</li>
                        @endforeach
                    </ul>
                @endif
                @if(session('csv_import.skipped_issues'))
                    <ul style="margin:8px 0 0; padding-left:20px;">
                        @foreach(session('csv_import.skipped_issues') as $studentName => $issues)
                            @foreach(array_unique($issues) as $issue)
                                <li>{{ $studentName }}: {{ $issue }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                @endif
                @if(session('csv_import.already_registered'))
                    <p style="margin:8px 0 0;">Check this student's credentials before adding.</p>
                @endif
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul style="margin:0; padding-left:20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="student-mgmt-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h2 style="margin:0; font-size:20px;">All Students</h2>
                <a class="btn btn-primary" href="{{ route('students.create') }}">
                    <i data-lucide="plus" style="width:16px; height:16px;"></i>
                    Add New Student
                </a>
            </div>

            <div class="student-list-controls">
                <input
                    id="student-management-search"
                    class="student-list-filter"
                    type="search"
                    placeholder="Search students"
                    aria-label="Search students by name or student ID"
                >
                <button
                    id="student-management-sort"
                    class="student-list-filter"
                    type="button"
                    aria-label="Sort by last name A-Z"
                    aria-pressed="false"
                >Sort by Last Name: A-Z</button>
                <div class="student-class-filter-group">
                    <i data-lucide="filter" style="width:16px; height:16px;"></i>
                    <select id="student-management-class-filter" class="student-list-filter" aria-label="Filter by class">
                        <option value="all">All Classes</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->name }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="student-count-badge" id="student-management-count">{{ $students->count() }} Students</div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>First Name</th>
                            <th>Middle Initial</th>
                            <th>Last Name</th>
                            <th>Class</th>
                            <th>Gender</th>
                            <th>Contact</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="student-management-table-body">
                        @foreach($students as $student)
                        <tr
                            data-student-row
                            data-student-search="{{ implode(' ', array_filter([$student->student_id, $student->first_name, $student->middle_initial, $student->last_name])) }}"
                            data-student-class="{{ $student->class }}"
                            data-student-last-name="{{ $student->last_name }}"
                            data-student-first-name="{{ $student->first_name }}"
                        >
                            <td style="font-weight:700;">{{ $student->student_id }}</td>
                            <td>{{ $student->first_name }}</td>
                            <td>{{ $student->middle_initial }}</td>
                            <td>{{ $student->last_name }}</td>
                            <td>{{ $student->class }}</td>
                            <td>{{ $student->gender }}</td>
                            <td>{{ $student->contact }}</td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a class="btn btn-success" style="padding:5px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;"
                                    href="{{ route('students.edit', $student) }}">
                                    <i data-lucide="edit-3" style="width:13px; height:13px;"></i>
                                    Edit
                                </a>
                                <button type="button" class="btn btn-danger" style="padding:5px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;" onclick="confirmDelete('{{ $student->id }}')">
                                    <i data-lucide="trash-2" style="width:13px; height:13px;"></i>
                                    Delete
                                </button>
                            </td>
                        </tr>
                        @endforeach
                        <tr id="student-management-empty" hidden>
                            <td colspan="8" style="padding:32px; text-align:center; color:var(--text-muted);">No students match the selected filters.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <nav class="student-management-pagination" aria-label="Student list pagination">
                <span id="student-management-pagination-status" aria-live="polite">Showing 0 students</span>
                <button id="student-management-previous-page" class="student-management-pagination-button" type="button" hidden>Previous</button>
                <button id="student-management-next-page" class="student-management-pagination-button" type="button" hidden>Next</button>
            </nav>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3>Add New Student</h3>
            @if($hasAddStudentErrors)
                <div class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="addForm" action="/admin/students" method="POST">
                @csrf
                <div class="form-group">
                    <label>Student ID</label>
                    <small>Generated automatically from the selected class when the student is saved.</small>
                </div>
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="add_first_name" class="form-control" value="{{ old('_method') !== 'PUT' ? old('first_name') : '' }}">
                </div>
                <div class="form-group">
                    <label>Middle Initial</label>
                    <input type="text" name="middle_initial" id="add_middle_initial" class="form-control" maxlength="1" placeholder="(optional)" value="{{ old('_method') !== 'PUT' ? old('middle_initial') : '' }}">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="add_last_name" class="form-control" value="{{ old('_method') !== 'PUT' ? old('last_name') : '' }}">
                </div>
                <input type="hidden" name="name" id="add_full_name" value="{{ old('_method') !== 'PUT' ? old('name') : '' }}">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('_method') !== 'PUT' ? old('email') : '' }}">
                </div>
                <div class="form-group">
                    <label>Class</label>
                    <select name="class" class="form-control" required>
                        <option value="" disabled {{ old('_method') !== 'PUT' && !old('class') ? 'selected' : '' }}>Select Class</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->name }}"{{ old('_method') !== 'PUT' && old('class') === $c->name ? ' selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control">
                        <option value="Male"{{ old('_method') !== 'PUT' && old('gender') === 'Male' ? ' selected' : '' }}>Male</option>
                        <option value="Female"{{ old('_method') !== 'PUT' && old('gender') === 'Female' ? ' selected' : '' }}>Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Contact</label>
                    <input type="text" name="contact" class="form-control" value="{{ old('_method') !== 'PUT' ? old('contact') : '' }}">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Save Student</button>
                    <button type="button" class="btn btn-danger" style="flex:1;" onclick="closeModal('addModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3>Edit Student</h3>
            @if($errors->any() && old('_method') === 'PUT')
                <div id="editErrorAlert" class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="editForm" method="POST" action="/admin/students/{{ old('_method') === 'PUT' ? old('edit_record_id') : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_record_id" id="edit_record_id" value="{{ old('edit_record_id') }}">
                <div class="form-group">
                    <label>Student ID</label>
                    <input type="text" id="edit_student_id" class="form-control" readonly value="{{ old('_method') === 'PUT' ? old('student_id') : '' }}">
                </div>
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="edit_first_name" class="form-control" required value="{{ old('_method') === 'PUT' ? old('first_name') : '' }}">
                </div>
                <div class="form-group">
                    <label>Middle Initial</label>
                    <input type="text" name="middle_initial" id="edit_middle_initial" class="form-control" maxlength="1" placeholder="(optional)" value="{{ old('_method') === 'PUT' ? old('middle_initial') : '' }}">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="edit_last_name" class="form-control" required value="{{ old('_method') === 'PUT' ? old('last_name') : '' }}">
                </div>
                <input type="hidden" name="name" id="edit_name">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required value="{{ old('_method') === 'PUT' ? old('email') : '' }}">
                </div>
                <div class="form-group">
                    <label>Class</label>
                    <select name="class" id="edit_class" class="form-control" required>
                        <option value="" disabled>Select Class</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->name }}"{{ old('_method') === 'PUT' && old('class') === $c->name ? ' selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" id="edit_gender" class="form-control" required>
                        <option value="Male"{{ old('_method') === 'PUT' && old('gender') === 'Male' ? ' selected' : '' }}>Male</option>
                        <option value="Female"{{ old('_method') === 'PUT' && old('gender') === 'Female' ? ' selected' : '' }}>Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Contact</label>
                    <input type="text" name="contact" id="edit_contact" class="form-control" required value="{{ old('_method') === 'PUT' ? old('contact') : '' }}">
                </div>
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" id="edit_current_password" class="form-control" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" id="edit_new_password" class="form-control" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" id="edit_new_password_confirmation" class="form-control" autocomplete="new-password">
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Update Student</button>
                    <button type="button" class="btn btn-danger" style="flex:1;" onclick="closeModal('editModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="custom-modal">
        <div class="custom-modal-content" style="width: 350px; text-align: center;">
            <h3 style="color: #dc2626; margin-top: 0;">Confirm Delete</h3>
            <p style="margin: 20px 0; font-size: 15px; color: #4b5563;">Are you sure you want to delete this student?</p>
            <form id="deleteForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn btn-danger" style="flex:1;">Yes, Delete</button>
                    <button type="button" class="btn btn-primary" style="flex:1; background-color: #6b7280; border: none;" onclick="closeModal('deleteModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const studentManagementBody = document.getElementById('student-management-table-body');
        const studentManagementRows = Array.from(studentManagementBody.querySelectorAll('[data-student-row]'));
        const studentManagementSearch = document.getElementById('student-management-search');
        const studentManagementClassFilter = document.getElementById('student-management-class-filter');
        const studentManagementSort = document.getElementById('student-management-sort');
        const studentManagementCount = document.getElementById('student-management-count');
        const studentManagementEmpty = document.getElementById('student-management-empty');
        const studentManagementPaginationStatus = document.getElementById('student-management-pagination-status');
        const studentManagementPreviousPage = document.getElementById('student-management-previous-page');
        const studentManagementNextPage = document.getElementById('student-management-next-page');
        let studentLastNameAscending = true;
        let studentManagementCurrentPage = 1;
        const studentsPerPage = 10;

        function renderStudentManagementRows() {
            const search = studentManagementSearch.value.trim().toLocaleLowerCase();
            const selectedClass = studentManagementClassFilter.value;
            let filteredRows = studentManagementRows.filter(row => {
                const matchesSearch = row.dataset.studentSearch.toLocaleLowerCase().includes(search);
                const matchesClass = selectedClass === 'all' || row.dataset.studentClass === selectedClass;
                return matchesSearch && matchesClass;
            });

            filteredRows.sort((a, b) => {
                const lastNameOrder = a.dataset.studentLastName.localeCompare(
                    b.dataset.studentLastName,
                    undefined,
                    { sensitivity: 'base' }
                );
                const firstNameOrder = a.dataset.studentFirstName.localeCompare(
                    b.dataset.studentFirstName,
                    undefined,
                    { sensitivity: 'base' }
                );
                const order = lastNameOrder || firstNameOrder;
                return studentLastNameAscending ? order : -order;
            });

            studentManagementRows.forEach(row => {
                row.hidden = true;
            });

            studentManagementCount.textContent = `${filteredRows.length} Students`;
            if (filteredRows.length === 0) {
                studentManagementEmpty.hidden = false;
                studentManagementEmpty.querySelector('td').textContent =
                    studentManagementRows.length === 0
                        ? 'No students available.'
                        : 'No students match the selected filters.';
                studentManagementPaginationStatus.textContent = 'Showing 0 students';
                studentManagementPreviousPage.hidden = true;
                studentManagementNextPage.hidden = true;
                studentManagementCurrentPage = 1;
                return;
            }

            studentManagementEmpty.hidden = true;
            const pageCount = Math.ceil(filteredRows.length / studentsPerPage);
            studentManagementCurrentPage = Math.min(studentManagementCurrentPage, pageCount);
            const firstStudentIndex = (studentManagementCurrentPage - 1) * studentsPerPage;
            const pageRows = filteredRows.slice(firstStudentIndex, firstStudentIndex + studentsPerPage);
            const lastStudentIndex = firstStudentIndex + pageRows.length;

            pageRows.forEach(row => {
                row.hidden = false;
                studentManagementBody.insertBefore(row, studentManagementEmpty);
            });

            studentManagementPaginationStatus.textContent =
                `Showing ${firstStudentIndex + 1}-${lastStudentIndex} of ${filteredRows.length} students`;
            studentManagementPreviousPage.hidden = studentManagementCurrentPage === 1;
            studentManagementNextPage.hidden = studentManagementCurrentPage === pageCount;
        }

        studentManagementSearch.addEventListener('input', function () {
            studentManagementCurrentPage = 1;
            renderStudentManagementRows();
        });
        studentManagementClassFilter.addEventListener('change', function () {
            studentManagementCurrentPage = 1;
            renderStudentManagementRows();
        });
        studentManagementPreviousPage.addEventListener('click', function () {
            if (studentManagementCurrentPage > 1) {
                studentManagementCurrentPage--;
                renderStudentManagementRows();
            }
        });
        studentManagementNextPage.addEventListener('click', function () {
            studentManagementCurrentPage++;
            renderStudentManagementRows();
        });
        studentManagementSort.addEventListener('click', function () {
            studentLastNameAscending = !studentLastNameAscending;
            const direction = studentLastNameAscending ? 'A-Z' : 'Z-A';
            this.textContent = `Sort by Last Name: ${direction}`;
            this.setAttribute('aria-label', `Sort by last name ${direction}`);
            this.setAttribute('aria-pressed', String(!studentLastNameAscending));
            studentManagementCurrentPage = 1;
            renderStudentManagementRows();
        });

        renderStudentManagementRows();

        function openModal(id) { 
            const modal = document.getElementById(id);
            modal.style.display = 'flex'; 
        }
        function closeModal(id) { 
            const modal = document.getElementById(id);
            modal.style.display = 'none'; 
        }
        
        function clearEditErrors() {
            const errorAlert = document.getElementById('editErrorAlert');
            if (errorAlert) {
                errorAlert.style.display = 'none';
            }
        }

        function confirmDelete(id) {
            document.getElementById('deleteForm').action = '/admin/students/' + id;
            openModal('deleteModal');
        }

        function editStudent(student) {
            clearEditErrors();
            document.getElementById('editForm').action = '/admin/students/' + student.id;
            document.getElementById('edit_record_id').value = student.id;
            document.getElementById('edit_student_id').value = student.student_id;

            // Try to split existing full name into parts
            const name = student.name || '';
            const parts = name.trim().split(/\s+/).filter(Boolean);
            let first = '';
            let last = '';
            let middle = '';
            if (parts.length === 1) {
                first = parts[0];
            } else if (parts.length === 2) {
                first = parts[0];
                last = parts[1];
            } else if (parts.length >= 3) {
                first = parts[0];
                last = parts[parts.length - 1];
                // take middle initial from the middle parts
                middle = parts.slice(1, parts.length - 1).map(p => p.charAt(0)).join('');
            }

            document.getElementById('edit_first_name').value = first;
            document.getElementById('edit_middle_initial').value = middle ? middle.charAt(0) : '';
            document.getElementById('edit_last_name').value = last;
            document.getElementById('edit_email').value = student.email;
            document.getElementById('edit_class').value = student.class;
            document.getElementById('edit_gender').value = student.gender;
            document.getElementById('edit_contact').value = student.contact;
            // set hidden edit_name as fallback
            document.getElementById('edit_name').value = name;
            openModal('editModal');
        }

        // Compose full name before submitting add or edit forms
        document.getElementById('addForm')?.addEventListener('submit', function (e) {
            const f = document.getElementById('add_first_name')?.value.trim() || '';
            const m = document.getElementById('add_middle_initial')?.value.trim() || '';
            const l = document.getElementById('add_last_name')?.value.trim() || '';
            const full = `${f}${m ? ' ' + m + '.' : ''}${l ? ' ' + l : ''}`.trim();
            document.getElementById('add_full_name').value = full;
        });

        document.getElementById('editForm')?.addEventListener('submit', function (e) {
            const f = document.getElementById('edit_first_name')?.value.trim() || '';
            const m = document.getElementById('edit_middle_initial')?.value.trim() || '';
            const l = document.getElementById('edit_last_name')?.value.trim() || '';
            const full = `${f}${m ? ' ' + m + '.' : ''}${l ? ' ' + l : ''}`.trim();
            document.getElementById('edit_name').value = full;
        });

        document.addEventListener('DOMContentLoaded', function () {
            const openAddOnError = {!! json_encode($hasAddStudentErrors) !!};
            const openEditOnError = {!! json_encode($errors->any() && old('_method') === 'PUT' && old('edit_record_id')) !!};
            if (openAddOnError) {
                openModal('addModal');
            }
            if (openEditOnError) {
                const editId = {!! json_encode(old('edit_record_id')) !!};
                if (editId) {
                    document.getElementById('editForm').action = '/admin/students/' + editId;
                    openModal('editModal');
                }
            }
        });

        window.onclick = function(event) {
            if (event.target.className === 'custom-modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
@endsection
