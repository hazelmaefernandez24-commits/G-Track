@extends('layouts.app')

@section('title', 'Admin Management')
@section('subtitle', 'Manage system administrators')

@push('styles')
<style>
    .admin-mgmt-card {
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
    .role-badge{
        padding:2px 8px;
        border-radius:4px;
        font-size:11px;
        font-weight:700;
        text-transform:uppercase;
    }
    .role-main{ background:#eff6ff; color:#1e40af; }
    .role-education{ background:#f3f4f6; color:#374151; }
</style>
@endpush

@section('content')
    <div style="max-width: 1000px;">
        @if(session('success'))
            <div class="alert management-success-alert" role="status" aria-live="polite">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif



        <div class="admin-mgmt-card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h2 style="margin:0; font-size:20px;">System Administrators</h2>
                <a class="btn btn-primary" href="{{ route('admins.create') }}">
                    <i data-lucide="plus" style="width:16px; height:16px;"></i>
                    Add New Admin
                </a>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Staff ID</th>
                            <th>First Name</th>
                            <th>Middle Initial</th>
                            <th>Last Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($admins as $admin)
                        <tr>
                            <td style="font-weight:700;">{{ $admin->staff_id }}</td>
                            <td>{{ $admin->first_name }}</td>
                            <td>{{ $admin->middle_initial }}</td>
                            <td>{{ $admin->last_name }}</td>
                            <td>{{ $admin->email }}</td>
                            <td>
                                <span class="role-badge {{ $admin->role === 'main' ? 'role-main' : 'role-education' }}">
                                    {{ $admin->role }}
                                </span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a class="btn btn-success" style="padding:5px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;"
                                    href="{{ route('admins.edit', $admin) }}">
                                    <i data-lucide="edit-3" style="width:13px; height:13px;"></i>
                                    Edit
                                </a>
                                @if($admin->id !== Auth::guard('admin')->id())
                                <button type="button" class="btn btn-danger" style="padding:5px 10px; font-size:12px; display:inline-flex; align-items:center; gap:5px;" onclick="confirmDelete('{{ $admin->id }}')">
                                    <i data-lucide="trash-2" style="width:13px; height:13px;"></i>
                                    Delete
                                </button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3>Add New Admin</h3>
            @if($errors->any() && old('_method') !== 'PUT')
                <div class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="addForm" action="/admin/admins" method="POST">
                @csrf
                <div class="form-group">
                    <label>Staff ID</label>
                    <small>Generated automatically from the selected role when the admin is saved.</small>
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
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('_method') !== 'PUT' ? old('email') : '' }}">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="education">Education</option>
                        <option value="main">Main Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Save Admin</button>
                    <button type="button" class="btn btn-danger" style="flex:1;" onclick="closeModal('addModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="custom-modal">
        <div class="custom-modal-content">
            <h3>Edit Admin</h3>
            @if($errors->any() && old('_method') === 'PUT')
                <div id="editErrorAlert" class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="editForm" method="POST" action="/admin/admins/{{ old('_method') === 'PUT' ? old('edit_record_id') : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_record_id" id="edit_record_id" value="{{ old('edit_record_id') }}">
                <div class="form-group">
                    <label>Staff ID</label>
                    <input type="text" id="edit_staff_id" class="form-control" readonly value="{{ old('_method') === 'PUT' ? old('staff_id') : '' }}">
                </div>
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="edit_first_name" class="form-control" value="{{ old('_method') === 'PUT' ? old('first_name') : '' }}">
                </div>
                <div class="form-group">
                    <label>Middle Initial</label>
                    <input type="text" name="middle_initial" id="edit_middle_initial" class="form-control" maxlength="1" placeholder="(optional)" value="{{ old('_method') === 'PUT' ? old('middle_initial') : '' }}">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="edit_last_name" class="form-control" value="{{ old('_method') === 'PUT' ? old('last_name') : '' }}">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control" value="{{ old('_method') === 'PUT' ? old('email') : '' }}">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="edit_role" class="form-control">
                        <option value="education">Education</option>
                        <option value="main">Main Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Set New Password <small>(leave blank to keep the current password)</small></label>
                    <input type="password" name="new_password" id="edit_new_password" class="form-control" autocomplete="new-password" minlength="6">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" id="edit_new_password_confirmation" class="form-control" autocomplete="new-password" minlength="6">
                </div>
                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Update Admin</button>
                    <button type="button" class="btn btn-danger" style="flex:1;" onclick="closeModal('editModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="custom-modal">
        <div class="custom-modal-content" style="width: 350px; text-align: center;">
            <h3 style="color: #dc2626; margin-top: 0;">Confirm Delete</h3>
            <p style="margin: 20px 0; font-size: 15px; color: #4b5563;">Are you sure you want to delete this admin?</p>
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
            document.getElementById('deleteForm').action = '/admin/admins/' + id;
            openModal('deleteModal');
        }

        function editAdmin(admin) {
            clearEditErrors();
            document.getElementById('editForm').action = '/admin/admins/' + admin.id;
            document.getElementById('edit_record_id').value = admin.id;
            document.getElementById('edit_staff_id').value = admin.staff_id;
            document.getElementById('edit_first_name').value = admin.first_name || '';
            document.getElementById('edit_middle_initial').value = admin.middle_initial || '';
            document.getElementById('edit_last_name').value = admin.last_name || '';
            document.getElementById('edit_email').value = admin.email;
            document.getElementById('edit_role').value = admin.role;
            if (document.getElementById('edit_current_password')) {
                document.getElementById('edit_current_password').value = '';
            }
            if (document.getElementById('edit_new_password')) {
                document.getElementById('edit_new_password').value = '';
            }
            if (document.getElementById('edit_new_password_confirmation')) {
                document.getElementById('edit_new_password_confirmation').value = '';
            }
            openModal('editModal');
        }

        document.getElementById('addForm')?.addEventListener('submit', function (e) {
            const f = document.getElementById('add_first_name')?.value.trim() || '';
            const m = document.getElementById('add_middle_initial')?.value.trim() || '';
            const l = document.getElementById('add_last_name')?.value.trim() || '';
        });

        document.addEventListener('DOMContentLoaded', function () {
            const openAddOnError = {!! json_encode($errors->any() && old('_method') !== 'PUT') !!};
            const openEditOnError = {!! json_encode($errors->any() && old('_method') === 'PUT' && old('edit_record_id')) !!};
            if (openAddOnError) {
                openModal('addModal');
            }
            if (openEditOnError) {
                const editId = {!! json_encode(old('edit_record_id')) !!};
                if (editId) {
                    document.getElementById('editForm').action = '/admin/admins/' + editId;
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
