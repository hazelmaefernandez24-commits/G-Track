<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>G!Track - @yield('title', 'Admin Dashboard')</title>
    
    <link rel="stylesheet" href="{{ asset('css/global-font.css') }}">
    <script src="https://unpkg.com/lucide@latest"></script>

    @stack('styles')

    <style>
        :root {
            --primary: #22BBEA;
            --primary-dark: #009DE1;
            --accent: #FF9933;
            --accent-dark: #FF9933;
            --text-main: #404040;
            --text-muted: rgba(64, 64, 64, 0.72);
            --bg-color: #F8FBFF;
            --panel-bg: #FFFFFF;
            --border-color: rgba(34, 187, 234, 0.18);
            --card-shadow: 0 20px 50px -30px rgba(64, 64, 64, 0.25);
            --online: #22BBEA;
            --offline: #FF9933;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            
            background-size: cover;
            background-position: center;
            opacity: 0.10;
            z-index: -1;
            pointer-events: none;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #009DE1 0%, #22BBEA 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: all 0.3s ease;
            position: fixed;
            height: 100vh;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .brand-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background-color: transparent;
        }

        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        .brand-text h2 {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 0.5px;
            line-height: 1.2;
        }

        .brand-text span {
            font-size: 12px;
            color: rgb(12, 20, 59);
            font-weight: 500;
        }

        .sidebar-nav {
            padding: 24px 16px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: rgba(255, 255, 255, 0.88);
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .nav-item:hover {
            background-color: rgba(255, 255, 255, 0.16);
            color: #FFFFFF;
        }

        .nav-item.active {
            background-color: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
            box-shadow: 0 14px 40px -24px rgba(0, 157, 225, 0.6);
        }

        .nav-item i {
            width: 20px;
            height: 20px;
        }

        .sidebar-footer {
            padding: 20px 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* --- MAIN CONTENT --- */
        .main-wrapper {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Top Header (Inside Main Wrapper) */
        .top-header {
            height: 80px;
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
            border-bottom: 1px solid rgba(34, 187, 234, 0.16);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .page-title h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-main);
        }

        .page-title p {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .header-actions {
            display: flex; 
            align-items: center;    
            gap: 20px;
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .profile-btn {
            position: relative;
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--text-muted);
        }

        .profile-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(34, 187, 234, 0.16);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .profile-dropdown {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            min-width: 220px;
            background: #FFFFFF;
            border: 1px solid rgba(34, 187, 234, 0.14);
            border-radius: 14px;
            box-shadow: var(--card-shadow);
            padding: 16px;
            z-index: 200;
            display: none;
        }

        .profile-dropdown.show {
            display: block;
        }

        .profile-dropdown .name { font-weight: 700; color: var(--text-main); }
        .profile-dropdown .meta { font-size: 13px; color: var(--text-muted); margin-bottom: 8px; }
        .profile-password-link {
            width: 100%;
            display: block;
            margin-top: 12px;
            padding: 9px 12px;
            border-radius: 8px;
            background: rgba(34, 187, 234, 0.1);
            color: var(--primary-dark);
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            border: 0;
            cursor: pointer;
        }
        .profile-password-link:hover {
            background: rgba(34, 187, 234, 0.18);
        }
        .password-dialog-backdrop,
        .profile-dialog-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.28);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        .password-dialog-backdrop.show,
        .profile-dialog-backdrop.show {
            display: flex;
        }
        .password-dialog,
        .profile-dialog {
            width: min(100%, 460px);
            padding: 28px;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
        }
        .password-dialog h2,
        .profile-dialog h2 {
            margin: 0 0 8px;
            color: var(--text-main);
            font-size: 22px;
        }
        .password-dialog-description,
        .profile-dialog-description {
            margin: 0 0 20px;
            color: var(--text-muted);
            font-size: 14px;
        }
        .password-dialog .form-group,
        .profile-dialog .form-group {
            margin-bottom: 16px;
        }
        .password-dialog label,
        .profile-dialog label {
            display: block;
            margin-bottom: 6px;
            color: var(--text-main);
            font-size: 13px;
            font-weight: 700;
        }
        .password-dialog input,
        .profile-dialog input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font: inherit;
        }
        .password-dialog input:focus,
        .profile-dialog input:focus {
            outline: none;
            border-color: var(--primary-dark);
            box-shadow: 0 0 0 3px rgba(34, 187, 234, 0.14);
        }
        .password-dialog-hint,
        .profile-dialog-hint {
            display: block;
            margin-top: 5px;
            color: var(--text-muted);
            font-size: 12px;
        }
        .password-dialog-error,
        .password-dialog-success,
        .profile-dialog-error,
        .profile-dialog-success {
            margin-bottom: 16px;
            padding: 11px 12px;
            border-radius: 8px;
            font-size: 13px;
        }
        .password-dialog-error,
        .profile-dialog-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }
        .password-dialog-success,
        .profile-dialog-success {
            border: 1px solid #a7f3d0;
            background: #ecfdf5;
            color: #065f46;
        }
        .password-dialog-actions,
        .profile-dialog-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }
        .password-dialog-cancel,
        .profile-dialog-cancel {
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            color: #374151;
            font-weight: 700;
            cursor: pointer;
        }

        .notification-btn:hover {
            background-color: rgba(34, 187, 234, 0.08);
            color: var(--text-main);
        }

        .notification-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            background-color: var(--accent);
            color: #404040;
            font-size: 10px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
        }

        /* Content Area */
        .content-area {
            padding: 32px 40px;
            flex: 1;
        }

        /* Global Card Styles */
        .card {
            background: var(--panel-bg);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 24px;
            box-shadow: var(--card-shadow);
        }

        .global-sos-backdrop {
            position: fixed;
            inset: 0;
            z-index: 5000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.62);
        }
        .global-sos-backdrop.show {
            display: flex;
        }
        .global-sos-dialog {
            width: min(100%, 480px);
            max-height: min(80vh, 640px);
            overflow-y: auto;
            padding: 28px;
            border: 1px solid #fecaca;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.3);
        }
        .global-sos-heading {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            color: #b91c1c;
        }
        .global-sos-heading h2 {
            font-size: 21px;
        }
        .global-sos-description {
            margin-bottom: 18px;
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.5;
        }
        .global-sos-list {
            display: grid;
            gap: 10px;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .global-sos-item {
            padding: 13px 14px;
            border: 1px solid #fee2e2;
            border-radius: 10px;
            background: #fff7f7;
        }
        .global-sos-student {
            margin-bottom: 4px;
            color: #7f1d1d;
            font-size: 14px;
            font-weight: 800;
        }
        .global-sos-message {
            color: #52525b;
            font-size: 13px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .global-sos-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }
        .global-sos-actions button {
            min-height: 42px;
            padding: 10px 15px;
            border-radius: 9px;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .global-sos-cancel {
            border: 1px solid #d1d5db;
            background: #fff;
            color: #374151;
        }
        .global-sos-open {
            border: 1px solid #b91c1c;
            background: #dc2626;
            color: #fff;
        }
        .global-sos-open:hover {
            background: #b91c1c;
        }

    </style>
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-icon">
                <img src="{{ asset('images/finalLOGO.png') }}" alt="G!Track logo">
            </div>
            <div class="brand-text">
            
                <h2>G!Track</h2>
                <span>ADMIN SYSTEM</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="/dashboard" class="nav-item {{ request()->is('dashboard') ? 'active' : '' }}">
                <i data-lucide="layout-dashboard"></i>
                Dashboard
            </a>
            <a href="/tracking" class="nav-item {{ request()->is('tracking') ? 'active' : '' }}">
                <i data-lucide="map-pin"></i>
                Real-Time Tracking
            </a>
            <a href="/activity" class="nav-item {{ request()->is('activity') ? 'active' : '' }}">
                <i data-lucide="activity"></i>
                Student List
            </a>
            <div style="margin: 16px 16px 0; font-size: 11px; font-weight: 800; color: rgb(12, 20, 59); text-transform: uppercase; letter-spacing: 0.5px;">Communications</div>
            <a href="{{ route('notifications.screen', ['screen' => 'messages']) }}" class="nav-item {{ request()->route('screen') === 'messages' || request()->is('notifications') ? 'active' : '' }}">
                <i data-lucide="message-circle"></i>
                Student Messages
            </a>
            <a href="{{ route('notifications.screen', ['screen' => 'alerts']) }}" class="nav-item {{ request()->route('screen') === 'alerts' ? 'active' : '' }}">
                <i data-lucide="siren"></i>
                Emergency Alerts
            </a>
            <a href="{{ route('notifications.screen', ['screen' => 'broadcasts']) }}" class="nav-item {{ request()->route('screen') === 'broadcasts' ? 'active' : '' }}">
                <i data-lucide="megaphone"></i>
                Broadcast Notifications
            </a>

            @if(Auth::guard('admin')->check() && Auth::guard('admin')->user()->role === 'main')
            <div style="margin: 16px 16px 8px; font-size: 11px; font-weight: 800; color: rgb(12, 20, 59); text-transform: uppercase; letter-spacing: 0.5px;">System Management</div>
            <a href="/admin/students" class="nav-item {{ request()->is('admin/students*') ? 'active' : '' }}">
                <i data-lucide="users-round"></i>
                Manage Students
            </a>
            <a href="/admin/classes" class="nav-item {{ request()->is('admin/classes*') ? 'active' : '' }}">
                <i data-lucide="graduation-cap"></i>
                Manage Classes
            </a>
            <a href="/admin/admins" class="nav-item {{ request()->is('admin/admins*') ? 'active' : '' }}">
                <i data-lucide="shield"></i>
                Manage Admins
            </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="nav-item" style="width: 100%; border: none; background: transparent; cursor: pointer; text-align: left;">
                    <i data-lucide="log-out"></i>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-wrapper">
        <header class="top-header">
            <div class="page-title">
                <h1>@yield('title', 'Overview')</h1>
                <p>@yield('subtitle', 'System status and analytics overview')</p>
            </div>
            
            <div class="header-actions">
                @php
                    $currentUser = Auth::guard('admin')->check() ? Auth::guard('admin')->user() : Auth::user();
                    $currentAdminId = $currentUser ? $currentUser->getKey() : null;
                    $currentAdminRole = $currentUser->role ?? null;

                    $studentMessagesQueryHeader = \Illuminate\Support\Facades\DB::table('messages')
                        ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                        ->where('messages.sender_type', 'student')
                        ->whereNull('messages.read_at');
                        
                    if ($currentAdminId && in_array($currentAdminRole, ['education', 'main'], true)) {
                        $studentMessagesQueryHeader->where('conversations.admin_id', $currentAdminId);
                    }
                    
                    $studentMessagesCountHeader = $studentMessagesQueryHeader->count();
                @endphp
                <a href="/notifications" class="notification-btn" title="Messages and Notifications">
                    <i data-lucide="message-square"></i>
                    @if($studentMessagesCountHeader > 0)
                        <span class="notification-badge">{{ $studentMessagesCountHeader }}</span>
                    @endif
                </a>

                {{-- Profile button + dropdown --}}
                <div style="position:relative">
                    <button id="profileBtn" class="profile-btn" aria-expanded="false" aria-haspopup="true">
                        <span class="profile-avatar">
                            @php
                                $user = Auth::guard('admin')->check() ? Auth::guard('admin')->user() : Auth::user();
                                $initials = '';
                                $displayName = null;
                                if ($user) {
                                    $displayName = $user->name ?? $user->user_name ?? null;
                                    if (!$displayName && isset($user->first_name, $user->last_name)) {
                                        $displayName = trim($user->first_name
                                            . ($user->middle_initial ? ' ' . $user->middle_initial . '.' : '')
                                            . ' ' . $user->last_name);
                                    }
                                    $displayName = is_string($displayName) ? trim($displayName) : '';
                                    if ($displayName !== '') {
                                        $parts = preg_split('/\\s+/', $displayName);
                                        $parts = array_filter($parts, fn($p) => $p !== '');
                                        $letters = array_map(function($p) { return mb_substr($p, 0, 1); }, $parts);
                                        $initials = strtoupper(implode('', $letters));
                                        if ($initials === '') {
                                            $initials = strtoupper(mb_substr($displayName, 0, 1));
                                        }
                                    }
                                }
                            @endphp
                            {{ $initials ?: 'A' }}
                        </span>
                    </button>

                    <div id="profileDropdown" class="profile-dropdown" role="menu">
                        @if($user)
                            <div style="display:flex; gap:10px; align-items:center; margin-bottom:8px;">
                                <div style="width:46px;height:46px;border-radius:50%;background:#EFF6FF;display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--sidebar-active);">{{ $initials ?: 'A' }}</div>
                                <div>
                                    <div style="font-size:13px; color:var(--text-muted); margin-bottom:4px;"><strong></strong> {{ $displayName ?: 'Unknown' }}</div>
                                    <div style="font-size:13px; color:var(--text-muted);"><strong>Role:</strong> {{ $user->role ?? 'N/A' }}</div>
                                </div>
                            </div>
                            @if(Auth::guard('admin')->check())
                                @if($user->role === 'education')
                                    <button type="button" id="editProfileBtn" class="profile-password-link" role="menuitem">Edit Profile</button>
                                    <button type="button" id="changePasswordBtn" class="profile-password-link" role="menuitem">Change Password</button>
                                @endif
                            @endif
                        @else
                            <div class="meta">Not signed in</div>
                        @endif
                    </div>
                </div>
            </div>
        </header>

        <div class="content-area">
            @yield('content')
        </div>
    </main>

    @if(Auth::guard('admin')->check())
        <div id="globalSosBackdrop" class="global-sos-backdrop" aria-hidden="true">
            <section class="global-sos-dialog" role="alertdialog" aria-modal="true" aria-labelledby="globalSosTitle" aria-describedby="globalSosDescription">
                <div class="global-sos-heading">
                    <h2 id="globalSosTitle">New SOS alert</h2>
                </div>
                <p id="globalSosDescription" class="global-sos-description">A student needs assistance. Open the SOS screen to respond. Cancel only dismisses this popup.</p>
                <ul id="globalSosList" class="global-sos-list"></ul>
                <div class="global-sos-actions">
                    <button id="globalSosCancel" class="global-sos-cancel" type="button">Cancel (remind in 1 minute)</button>
                    <button id="globalSosOpen" class="global-sos-open" type="button">Open SOS Screen</button>
                </div>
            </section>
        </div>
    @endif

    @if(Auth::guard('admin')->check())
        @if($user->role === 'education')
        <div id="profileDialogBackdrop" class="profile-dialog-backdrop" aria-hidden="true">
            <section class="profile-dialog" role="dialog" aria-modal="true" aria-labelledby="profileDialogTitle">
                <h2 id="profileDialogTitle">Edit Profile</h2>
                <p class="profile-dialog-description">Update your name and email address.</p>

                @if($errors->profile->any())
                    <div class="profile-dialog-error" role="alert">
                        @foreach($errors->profile->get('first_name') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @foreach($errors->profile->get('middle_initial') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @foreach($errors->profile->get('last_name') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @foreach($errors->profile->get('email') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if(session('profile_update_status'))
                    <div class="profile-dialog-success" role="status">{{ session('profile_update_status') }}</div>
                @endif

                <form action="{{ route('account.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="profile_first_name">First Name</label>
                        <input id="profile_first_name" type="text" name="first_name"
                               value="{{ old('first_name', $user->first_name) }}" autocomplete="given-name" required>
                    </div>

                    <div class="form-group">
                        <label for="profile_middle_initial">Middle Initial <span class="profile-dialog-hint" style="display:inline;">(optional)</span></label>
                        <input id="profile_middle_initial" type="text" name="middle_initial"
                               value="{{ old('middle_initial', $user->middle_initial) }}" maxlength="1" autocomplete="additional-name">
                    </div>

                    <div class="form-group">
                        <label for="profile_last_name">Last Name</label>
                        <input id="profile_last_name" type="text" name="last_name"
                               value="{{ old('last_name', $user->last_name) }}" autocomplete="family-name" required>
                    </div>

                    <div class="form-group">
                        <label for="profile_email">Email</label>
                        <input id="profile_email" type="email" name="email"
                               value="{{ old('email', $user->email) }}" autocomplete="email" required>
                    </div>

                    <div class="profile-dialog-actions">
                        <button type="button" id="closeProfileDialog" class="profile-dialog-cancel">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </section>
        </div>
        @endif

        @if($user->role === 'education')
        <div id="passwordDialogBackdrop" class="password-dialog-backdrop" aria-hidden="true">
            <section class="password-dialog" role="dialog" aria-modal="true" aria-labelledby="passwordDialogTitle">
                <h2 id="passwordDialogTitle">Change Password</h2>
                <p class="password-dialog-description">Enter your current password and choose a new one.</p>

                @if($errors->has('current_password') || $errors->has('new_password'))
                    <div class="password-dialog-error" role="alert">
                        @foreach($errors->get('current_password') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        @foreach($errors->get('new_password') as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if(session('password_change_status'))
                    <div class="password-dialog-success" role="status">{{ session('password_change_status') }}</div>
                @endif

                <form action="{{ route('account.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input id="current_password" type="password" name="current_password"
                               autocomplete="current-password" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input id="new_password" type="password" name="new_password"
                               autocomplete="new-password" minlength="6" required>
                        <small class="password-dialog-hint">Use at least 6 characters.</small>
                    </div>

                    <div class="form-group">
                        <label for="new_password_confirmation">Confirm New Password</label>
                        <input id="new_password_confirmation" type="password" name="new_password_confirmation"
                               autocomplete="new-password" minlength="6" required>
                    </div>

                    <div class="password-dialog-actions">
                        <button type="button" id="closePasswordDialog" class="password-dialog-cancel">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </div>
                </form>
            </section>
        </div>
    @endif
    @endif

    <script>
        // Initialize Lucide icons
        lucide.createIcons();

        const notificationAudioContextClass = window.AudioContext || window.webkitAudioContext;
        const notificationSoundPatterns = {
            studentMessage: [
                { frequency: 880, duration: 0.12 },
                { frequency: 1175, duration: 0.16 }
            ],
            sosAlert: [
                { frequency: 520, duration: 0.18 },
                { frequency: 760, duration: 0.18 },
                { frequency: 520, duration: 0.18 },
                { frequency: 760, duration: 0.24 }
            ],
            sosVideoReady: { emergency: true }
        };
        let notificationAudioContext = null;
        let queuedNotificationSounds = [];
        let nextNotificationSoundAt = 0;

        function playNotificationPattern(pattern) {
            let startAt = Math.max(notificationAudioContext.currentTime + 0.02, nextNotificationSoundAt);

            if (pattern.emergency) {
                const duration = 3;
                const endAt = startAt + duration;
                const oscillator = notificationAudioContext.createOscillator();
                const gain = notificationAudioContext.createGain();

                oscillator.type = 'sawtooth';
                for (let cycle = 0; cycle < 4; cycle++) {
                    const cycleStart = startAt + cycle * 0.75;
                    oscillator.frequency.setValueAtTime(520, cycleStart);
                    oscillator.frequency.linearRampToValueAtTime(920, cycleStart + 0.375);
                    oscillator.frequency.linearRampToValueAtTime(520, cycleStart + 0.75);
                }
                gain.gain.setValueAtTime(0.0001, startAt);
                gain.gain.exponentialRampToValueAtTime(0.14, startAt + 0.04);
                gain.gain.setValueAtTime(0.14, endAt - 0.06);
                gain.gain.exponentialRampToValueAtTime(0.0001, endAt);
                oscillator.connect(gain);
                gain.connect(notificationAudioContext.destination);
                oscillator.start(startAt);
                oscillator.stop(endAt);
                nextNotificationSoundAt = endAt + 0.06;
                return;
            }

            pattern.forEach((tone) => {
                const oscillator = notificationAudioContext.createOscillator();
                const gain = notificationAudioContext.createGain();
                const endAt = startAt + tone.duration;

                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(tone.frequency, startAt);
                gain.gain.setValueAtTime(0.0001, startAt);
                gain.gain.exponentialRampToValueAtTime(0.14, startAt + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, endAt);
                oscillator.connect(gain);
                gain.connect(notificationAudioContext.destination);
                oscillator.start(startAt);
                oscillator.stop(endAt);
                startAt = endAt + 0.06;
            });

            nextNotificationSoundAt = startAt;
        }

        async function unlockNotificationAudio() {
            if (!notificationAudioContextClass) {
                return;
            }

            try {
                notificationAudioContext = notificationAudioContext || new notificationAudioContextClass();
                await notificationAudioContext.resume();
                if (notificationAudioContext.state === 'running') {
                    const queuedSounds = queuedNotificationSounds.filter((sound) => Date.now() - sound.queuedAt < 15000);
                    queuedNotificationSounds = [];
                    queuedSounds.forEach((sound) => playNotificationPattern(notificationSoundPatterns[sound.name]));
                }
            } catch (error) {
                console.error('Unable to enable notification sounds.', error);
            }
        }

        document.addEventListener('pointerdown', unlockNotificationAudio);
        document.addEventListener('keydown', unlockNotificationAudio);
        window.gtrackNotificationSounds = {
            play(name) {
                const pattern = notificationSoundPatterns[name];
                if (!pattern) {
                    return;
                }

                if (!notificationAudioContext || notificationAudioContext.state !== 'running') {
                    queuedNotificationSounds.push({ name, queuedAt: Date.now() });
                    queuedNotificationSounds = queuedNotificationSounds.slice(-5);
                    return;
                }

                playNotificationPattern(pattern);
            }
        };

        // Global polling for Notifications
        let previousStudentMessageCount = null;
        function pollGlobalStats() {
            const adminId = "{{ $currentAdminId ?? '' }}";
            const adminRole = "{{ $currentAdminRole ?? '' }}";
            fetch(`/api/dashboard/stats?admin_id=${adminId}&role=${adminRole}`)
                .then(res => res.json())
                .then(data => {
                    const studentMessageCount = Number(data.studentMessagesCount);
                    if (Number.isFinite(studentMessageCount)) {
                        if (previousStudentMessageCount !== null && studentMessageCount > previousStudentMessageCount) {
                            window.gtrackNotificationSounds.play('studentMessage');
                        }
                        previousStudentMessageCount = studentMessageCount;
                    }

                    const badge = document.querySelector('.notification-badge');
                    if (studentMessageCount > 0) {
                        if (badge) {
                            badge.textContent = studentMessageCount;
                        } else {
                            const btn = document.querySelector('.notification-btn');
                            if(btn) {
                                btn.innerHTML += `<span class="notification-badge">${studentMessageCount}</span>`;
                            }
                        }
                    } else if (badge) {
                        badge.remove();
                    }
                })
                .catch(err => console.error('Global poll error:', err));
        }

        // Only poll if we are authenticated/on a valid page
        setInterval(pollGlobalStats, 10000);
        pollGlobalStats();

        // Profile dropdown toggle
        document.addEventListener('DOMContentLoaded', function() {
            const profileBtn = document.getElementById('profileBtn');
            const profileDropdown = document.getElementById('profileDropdown');
            const editProfileBtn = document.getElementById('editProfileBtn');
            const profileDialogBackdrop = document.getElementById('profileDialogBackdrop');
            const closeProfileDialog = document.getElementById('closeProfileDialog');
            const profileFirstNameInput = document.getElementById('profile_first_name');
            const changePasswordBtn = document.getElementById('changePasswordBtn');
            const passwordDialogBackdrop = document.getElementById('passwordDialogBackdrop');
            const closePasswordDialog = document.getElementById('closePasswordDialog');
            const currentPasswordInput = document.getElementById('current_password');

            function openPasswordDialog() {
                if (!passwordDialogBackdrop) return;
                passwordDialogBackdrop.classList.add('show');
                passwordDialogBackdrop.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                currentPasswordInput?.focus();
            }

            function closePasswordDialogOverlay() {
                if (!passwordDialogBackdrop) return;
                passwordDialogBackdrop.classList.remove('show');
                passwordDialogBackdrop.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            function openProfileDialog() {
                if (!profileDialogBackdrop) return;
                profileDialogBackdrop.classList.add('show');
                profileDialogBackdrop.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                profileFirstNameInput?.focus();
            }

            function closeProfileDialogOverlay() {
                if (!profileDialogBackdrop) return;
                profileDialogBackdrop.classList.remove('show');
                profileDialogBackdrop.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            if (profileBtn && profileDropdown) {
                profileBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const open = profileDropdown.classList.toggle('show');
                    profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                });

                // Close when clicking outside
                document.addEventListener('click', function(ev) {
                    if (!profileDropdown.contains(ev.target) && !profileBtn.contains(ev.target)) {
                        profileDropdown.classList.remove('show');
                        profileBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            if (editProfileBtn && profileDialogBackdrop) {
                editProfileBtn.addEventListener('click', function() {
                    profileDropdown?.classList.remove('show');
                    profileBtn?.setAttribute('aria-expanded', 'false');
                    openProfileDialog();
                });

                closeProfileDialog?.addEventListener('click', closeProfileDialogOverlay);

                profileDialogBackdrop.addEventListener('click', function(event) {
                    if (event.target === profileDialogBackdrop) {
                        closeProfileDialogOverlay();
                    }
                });

                @if($errors->profile->any() || session('profile_update_status'))
                    openProfileDialog();
                @endif
            }

            if (changePasswordBtn && passwordDialogBackdrop) {
                changePasswordBtn.addEventListener('click', function() {
                    profileDropdown?.classList.remove('show');
                    profileBtn?.setAttribute('aria-expanded', 'false');
                    openPasswordDialog();
                });

                closePasswordDialog?.addEventListener('click', closePasswordDialogOverlay);

                passwordDialogBackdrop.addEventListener('click', function(event) {
                    if (event.target === passwordDialogBackdrop) {
                        closePasswordDialogOverlay();
                    }
                });

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        if (profileDialogBackdrop?.classList.contains('show')) {
                            closeProfileDialogOverlay();
                        }
                        if (passwordDialogBackdrop.classList.contains('show')) {
                            closePasswordDialogOverlay();
                        }
                    }
                });

                @if($errors->has('current_password') || $errors->has('new_password') || session('password_change_status'))
                    openPasswordDialog();
                @endif
            }
        });
    </script>

    @if(Auth::guard('admin')->check())
        <script>
            (function () {
                const backdrop = document.getElementById('globalSosBackdrop');
                const list = document.getElementById('globalSosList');
                const title = document.getElementById('globalSosTitle');
                const cancelButton = document.getElementById('globalSosCancel');
                const openButton = document.getElementById('globalSosOpen');
                const dismissedStorageKey = @json('gtrack:dismissed-sos:' . $currentAdminId);
                const alertsUrl = @json(route('notifications.screen', ['screen' => 'alerts']));
                const pendingAlerts = new Map();
                const observedAlerts = new Map();
                const snoozedAlerts = new Map();
                let pollInProgress = false;
                let initialAlertPollComplete = false;
                let reminderTimeout = null;

                try {
                    const savedSnoozes = JSON.parse(localStorage.getItem(dismissedStorageKey) || '{}');
                    if (savedSnoozes && typeof savedSnoozes === 'object' && !Array.isArray(savedSnoozes)) {
                        for (const [key, expiresAt] of Object.entries(savedSnoozes)) {
                            if (Number.isFinite(expiresAt) && expiresAt > Date.now()) {
                                snoozedAlerts.set(key, expiresAt);
                            }
                        }
                    }
                } catch (error) {
                    console.error('Unable to read SOS reminder times from browser storage.', error);
                }

                function saveSnoozedAlerts() {
                    try {
                        localStorage.setItem(dismissedStorageKey, JSON.stringify(Object.fromEntries(snoozedAlerts)));
                    } catch (error) {
                        console.error('Unable to save SOS reminder times to browser storage.', error);
                    }
                }

                function scheduleReminder() {
                    if (reminderTimeout !== null) {
                        window.clearTimeout(reminderTimeout);
                        reminderTimeout = null;
                    }

                    const nextReminderAt = Math.min(...snoozedAlerts.values());
                    if (Number.isFinite(nextReminderAt)) {
                        reminderTimeout = window.setTimeout(
                            pollActiveSosAlerts,
                            Math.max(0, nextReminderAt - Date.now())
                        );
                    }
                }

                function setPopupVisible(visible) {
                    const wasVisible = backdrop.classList.contains('show');
                    backdrop.classList.toggle('show', visible);
                    backdrop.setAttribute('aria-hidden', visible ? 'false' : 'true');
                    const anotherDialogOpen = document.querySelector(
                        '.profile-dialog-backdrop.show, .password-dialog-backdrop.show'
                    );
                    document.body.style.overflow = visible || anotherDialogOpen ? 'hidden' : '';
                    if (visible && !wasVisible) {
                        openButton.focus();
                        if ([...pendingAlerts.values()].some((alert) => Boolean(alert.video_url))) {
                            window.gtrackNotificationSounds.play('sosVideoReady');
                        }
                    }
                }

                function renderAlerts() {
                    list.replaceChildren();

                    for (const alert of pendingAlerts.values()) {
                        const item = document.createElement('li');
                        item.className = 'global-sos-item';

                        const student = document.createElement('div');
                        student.className = 'global-sos-student';
                        student.textContent = alert.student_name || 'Unknown student';

                        const message = document.createElement('div');
                        message.className = 'global-sos-message';
                        message.textContent = alert.description || 'SOS assistance requested.';

                        item.append(student, message);
                        list.append(item);
                    }

                    const count = pendingAlerts.size;
                    title.textContent = count === 1 ? 'New SOS alert' : `${count} new SOS alerts`;
                    setPopupVisible(count > 0);
                }

                function dismissCurrentAlerts() {
                    const remindAt = Date.now() + 60 * 1000;
                    for (const key of pendingAlerts.keys()) {
                        snoozedAlerts.set(key, remindAt);
                    }
                    pendingAlerts.clear();
                    saveSnoozedAlerts();
                    renderAlerts();
                    scheduleReminder();
                }

                async function pollActiveSosAlerts() {
                    if (pollInProgress) {
                        return;
                    }

                    pollInProgress = true;
                    try {
                        const response = await fetch(@json(route('notifications.sos.active')), {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin'
                        });
                        if (!response.ok) {
                            throw new Error(`SOS alert polling failed with status ${response.status}.`);
                        }

                        const data = await response.json();
                        const alerts = Array.isArray(data.alerts) ? data.alerts : [];
                        const activeKeys = new Set(alerts.map((alert) => alert.notification_key));

                        for (const key of observedAlerts.keys()) {
                            if (!activeKeys.has(key)) {
                                observedAlerts.delete(key);
                            }
                        }
                        for (const key of pendingAlerts.keys()) {
                            if (!activeKeys.has(key)) {
                                pendingAlerts.delete(key);
                            }
                        }
                        for (const key of snoozedAlerts.keys()) {
                            if (!activeKeys.has(key)) {
                                snoozedAlerts.delete(key);
                            }
                        }

                        for (const alert of alerts) {
                            const key = alert.notification_key;
                            const videoAvailable = Boolean(alert.video_url);
                            const previouslyObserved = observedAlerts.get(key);
                            if (initialAlertPollComplete) {
                                if (!previouslyObserved) {
                                    window.gtrackNotificationSounds.play('sosAlert');
                                    if (videoAvailable && backdrop.classList.contains('show')) {
                                        window.gtrackNotificationSounds.play('sosVideoReady');
                                    }
                                } else if (!previouslyObserved.videoAvailable && videoAvailable) {
                                    window.gtrackNotificationSounds.play('sosVideoReady');
                                }
                            }
                            observedAlerts.set(key, { videoAvailable });

                            const remindAt = snoozedAlerts.get(alert.notification_key);
                            if (remindAt && remindAt > Date.now()) {
                                continue;
                            }
                            snoozedAlerts.delete(alert.notification_key);
                            pendingAlerts.set(alert.notification_key, alert);
                        }

                        saveSnoozedAlerts();
                        renderAlerts();
                        initialAlertPollComplete = true;
                        scheduleReminder();
                    } catch (error) {
                        console.error('Unable to check for active SOS alerts.', error);
                    } finally {
                        pollInProgress = false;
                    }
                }

                cancelButton.addEventListener('click', dismissCurrentAlerts);
                openButton.addEventListener('click', function () {
                    dismissCurrentAlerts();
                    window.location.assign(alertsUrl);
                });
                backdrop.addEventListener('click', function (event) {
                    if (event.target === backdrop) {
                        dismissCurrentAlerts();
                    }
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && backdrop.classList.contains('show')) {
                        dismissCurrentAlerts();
                    }
                });

                pollActiveSosAlerts();
                window.setInterval(pollActiveSosAlerts, 10000);
            })();
        </script>
    @endif
    
    @stack('scripts')
</body>
</html>
