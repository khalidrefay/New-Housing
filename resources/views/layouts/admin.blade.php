<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام السكن') — لوحة التحكم</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        * { font-family: 'Cairo', sans-serif; }
        .nav-link { @apply flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors text-slate-300 hover:bg-slate-700 hover:text-white; }
        .nav-link.active { @apply bg-slate-600 text-white; }
        .nav-section { @apply pt-3 pb-1 px-4 text-slate-500 text-xs font-semibold uppercase tracking-wider; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900">

<div class="flex h-screen overflow-hidden">

    {{-- Sidebar --}}
    <aside class="w-64 bg-slate-900 flex flex-col shrink-0 overflow-y-auto">
        <div class="px-5 py-6 border-b border-slate-800">
            <h1 class="text-white font-bold text-lg"><span class="inline-flex items-center gap-2"><x-icon name="logo" class="w-6 h-6"/> نظام السكن</span></h1>
            <p class="text-slate-400 text-xs mt-0.5">
                @role('super_admin') مدير أعلى @elserole('finance') الإدارة المالية @else مسؤول سكن @endrole
            </p>
            @role('super_admin')
            <form method="POST" action="{{ route('admin.branch.switch') }}" class="mt-3">
                @csrf
                <label class="block text-slate-500 text-xs mb-1">الفرع المعروض</label>
                <select name="branch_id" onchange="this.form.submit()" class="w-full bg-slate-800 border border-slate-700 text-slate-200 text-sm rounded-lg px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-slate-500">
                    <option value="">كل الفروع</option>
                    @foreach(\App\Models\Branch::orderBy('id')->get() as $br)
                    <option value="{{ $br->id }}" {{ \App\Support\BranchContext::id() === $br->id ? 'selected' : '' }}>{{ $br->name }}</option>
                    @endforeach
                </select>
            </form>
            @else
            <p class="text-teal-400 text-xs mt-1 font-medium">فرع {{ auth()->user()->branch?->name ?? '—' }}</p>
            @endrole
        </div>

        <nav class="flex-1 px-3 py-4 space-y-0.5">
            @hasanyrole('super_admin|housing_admin')
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <x-icon name="home"/> الرئيسية
            </a>
            @endhasanyrole

            @can('buildings.view')
            <p class="nav-section">المباني</p>
            <a href="{{ route('admin.buildings.index') }}" class="nav-link {{ request()->routeIs('admin.buildings.*') ? 'active' : '' }}">
                <x-icon name="building"/> العمارات
            </a>
            @endcan

            @can('applications.view')
            <p class="nav-section">الطلبات</p>
            <a href="{{ route('admin.applications.index') }}" class="nav-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}">
                <x-icon name="clipboard"/> طلبات السكن
            </a>
            <a href="{{ route('admin.waitlist.index') }}" class="nav-link {{ request()->routeIs('admin.waitlist.*') ? 'active' : '' }}">
                <x-icon name="clock"/> الانتظار والدفع
            </a>
            @endcan

            @can('payments.view')
            <a href="{{ route('admin.payments.index') }}" class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                <x-icon name="card"/> المدفوعات
            </a>
            @endcan

            @can('acceptance-criteria.view')
            <p class="nav-section">القبول والتوزيع</p>
            <a href="{{ route('admin.acceptance-criteria.index') }}" class="nav-link {{ request()->routeIs('admin.acceptance-criteria.*') ? 'active' : '' }}">
                <x-icon name="scale"/> معايير القبول وجولاته
            </a>
            @endcan
            @can('distribution.run')
            <a href="{{ route('admin.distribution.index') }}" class="nav-link {{ request()->routeIs('admin.distribution.*') ? 'active' : '' }}">
                <x-icon name="grid"/> التوزيع على الغرف
            </a>
            @endcan

            @can('reports.view-all')
            <p class="nav-section">التقارير</p>
            <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <x-icon name="report"/> التقارير
            </a>
            @endcan
            @can('attendance.view-all')
            <a href="{{ route('admin.attendance.index') }}" class="nav-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                <x-icon name="calendar"/> سجل الحضور
            </a>
            @endcan

            @can('complaints.view-all')
            <p class="nav-section">الشكاوى</p>
            <a href="{{ route('admin.complaints.index') }}" class="nav-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                <x-icon name="wrench"/> الشكاوى والصيانة
            </a>
            @endcan

            @can('form-fields.view')
            <p class="nav-section">الإعدادات</p>
            <a href="{{ route('admin.form-fields.index') }}" class="nav-link {{ request()->routeIs('admin.form-fields.*') ? 'active' : '' }}">
                <x-icon name="sliders"/> حقول نموذج التقديم
            </a>
            @endcan
            @can('seasons.view')
            <a href="{{ route('admin.seasons.index') }}" class="nav-link {{ request()->routeIs('admin.seasons.*') ? 'active' : '' }}">
                <x-icon name="calendar"/> مواسم التسكين والرسوم
            </a>
            @endcan

            @role('super_admin')
            @cannot('form-fields.view')<p class="nav-section">الإعدادات</p>@endcannot
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <x-icon name="users"/> المستخدمون
            </a>
            <a href="{{ route('admin.audits.index') }}" class="nav-link {{ request()->routeIs('admin.audits.*') ? 'active' : '' }}">
                <x-icon name="clock"/> سجل التدقيق
            </a>
            @endrole
        </nav>

        <div class="px-3 py-4 border-t border-slate-800">
            <div class="flex items-center gap-3 mb-3 px-2">
                <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-sm font-bold text-white">
                    {{ mb_substr(auth()->user()->name, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-400">{{ auth()->user()->role_name_arabic }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full text-right text-sm text-slate-400 hover:text-white px-4 py-2 rounded-lg hover:bg-slate-800 transition-colors">
                    <span class="inline-flex items-center gap-2"><x-icon name="logout" class="w-4 h-4"/> تسجيل الخروج</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <main class="flex-1 overflow-y-auto">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between sticky top-0 z-10">
            <h2 class="font-bold text-gray-800 text-lg">@yield('page-title', 'لوحة التحكم')</h2>
            <div class="flex items-center gap-4"><span class="text-sm text-gray-400">{{ now()->translatedFormat('l، j F Y') }}</span><x-bell/></div>
        </header>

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
