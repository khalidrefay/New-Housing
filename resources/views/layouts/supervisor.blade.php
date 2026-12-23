<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام السكن') — مشرف</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        * { font-family: 'Cairo', sans-serif; }
        .sidebar-link { @apply flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors text-teal-100 hover:bg-teal-700; }
        .sidebar-link.active { @apply bg-teal-600 text-white; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900">

<div class="flex h-screen overflow-hidden">

    {{-- Sidebar --}}
    <aside class="w-64 bg-teal-900 flex flex-col shrink-0 overflow-y-auto">
        <div class="px-5 py-6 border-b border-teal-800">
            <h1 class="text-white font-bold text-lg leading-tight">نظام السكن</h1>
            <p class="text-teal-400 text-xs mt-0.5">لوحة المشرف — فرع {{ auth()->user()->branch?->name ?? '—' }}</p>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1">
            <a href="{{ route('supervisor.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('supervisor.dashboard') ? 'active' : '' }}">
                <x-icon name="home"/> الرئيسية
            </a>
            <a href="{{ route('supervisor.students.index') }}" class="sidebar-link {{ request()->routeIs('supervisor.students.*') ? 'active' : '' }}">
                <x-icon name="users"/> الطلاب
            </a>
            <div class="pt-2 pb-1 px-4 text-teal-500 text-xs font-semibold uppercase tracking-wider">الحضور</div>
            <a href="{{ route('supervisor.attendance.index') }}"
               class="sidebar-link {{ request()->routeIs('supervisor.attendance.index') ? 'active' : '' }}">
                <x-icon name="clipboard"/> تسجيل الحضور اليومي
            </a>
            <a href="{{ route('supervisor.attendance.monthly') }}"
               class="sidebar-link {{ request()->routeIs('supervisor.attendance.monthly') ? 'active' : '' }}">
                <x-icon name="calendar"/> التقرير الشهري
            </a>
            <div class="pt-2 pb-1 px-4 text-teal-500 text-xs font-semibold uppercase tracking-wider">الشكاوى</div>
            <a href="{{ route('supervisor.complaints.index') }}"
               class="sidebar-link {{ request()->routeIs('supervisor.complaints.*') ? 'active' : '' }}">
                <x-icon name="wrench"/> الشكاوى والصيانة
            </a>
            <div class="pt-2 pb-1 px-4 text-teal-500 text-xs font-semibold uppercase tracking-wider">التقارير</div>
            <a href="{{ route('supervisor.reports.monthly') }}"
               class="sidebar-link {{ request()->routeIs('supervisor.reports.*') ? 'active' : '' }}">
                <x-icon name="chart"/> التقارير الشهرية
            </a>
        </nav>

        <div class="px-3 py-4 border-t border-teal-800">
            <div class="flex items-center gap-3 mb-3 px-2">
                <div class="w-8 h-8 rounded-full bg-teal-700 flex items-center justify-center text-sm font-bold text-white">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-teal-400">مشرف عمارة</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full text-right text-sm text-teal-300 hover:text-white px-4 py-2 rounded-lg hover:bg-teal-800 transition-colors">
                    <span class="inline-flex items-center gap-2"><x-icon name="logout" class="w-4 h-4"/> تسجيل الخروج</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <main class="flex-1 overflow-y-auto">
        {{-- Top bar --}}
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between sticky top-0 z-10">
            <h2 class="font-bold text-gray-800 text-lg">@yield('page-title', 'الرئيسية')</h2>
            <div class="flex items-center gap-4"><span class="text-sm text-gray-400">{{ now()->translatedFormat('l، j F Y') }}</span><x-bell/></div>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="mx-6 mt-4 bg-green-50 border border-green-300 rounded-xl p-4 flex items-center gap-3">
            <x-icon name="check"/>
            <p class="text-green-800 text-sm">{{ session('success') }}</p>
        </div>
        @endif
        @if(session('error'))
        <div class="mx-6 mt-4 bg-red-50 border border-red-300 rounded-xl p-4 flex items-center gap-3">
            <x-icon name="x"/>
            <p class="text-red-800 text-sm">{{ session('error') }}</p>
        </div>
        @endif

        <div class="p-6">
            @yield('content')
        </div>
    </main>
</div>

</body>
</html>
