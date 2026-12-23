<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام السكن') — بوابة الطالب</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        * { font-family: 'Cairo', sans-serif; }
        .tab { @apply flex items-center gap-2 px-3 py-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-800 whitespace-nowrap; }
        .tab.active { @apply border-indigo-600 text-indigo-700; }
        .field { @apply w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-300 disabled:bg-gray-50 disabled:text-gray-500; }
        .btn { @apply inline-block text-center bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium; }
        .btn-light { @apply inline-block text-center border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 px-6 py-2.5 rounded-lg text-sm font-medium; }
        .card { @apply bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 min-h-screen">
<header class="bg-white border-b border-gray-200 sticky top-0 z-10">
    <div class="max-w-4xl mx-auto px-4">
        <div class="flex items-center justify-between py-3 gap-3">
            <a href="{{ route('student.dashboard') }}" class="font-bold text-gray-800 inline-flex items-center gap-2"><x-icon name="logo" class="w-6 h-6 text-indigo-600"/> نظام السكن</a>
            <div class="flex items-center gap-4">
                <x-bell/>
                <span class="hidden sm:inline text-sm text-gray-600 truncate max-w-[14rem]">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="text-gray-400 hover:text-gray-700 block" aria-label="تسجيل الخروج" title="تسجيل الخروج"><x-icon name="logout"/></button>
                </form>
            </div>
        </div>
        <nav class="flex gap-1 overflow-x-auto -mb-px">
            @foreach([
                ['student.dashboard', 'student.dashboard', 'home', 'الرئيسية'],
                ['student.application.edit', 'student.application.*', 'clipboard', 'طلب السكن'],
                ['student.payment.show', 'student.payment.*', 'card', 'الدفع'],
                ['student.complaints.index', 'student.complaints.*', 'wrench', 'الشكاوى'],
            ] as [$to, $match, $icon, $label])
            <a href="{{ route($to) }}" class="tab {{ request()->routeIs($match) ? 'active' : '' }}"><x-icon :name="$icon" class="w-4 h-4"/> {{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>

<main class="max-w-4xl mx-auto px-4 py-6 space-y-6">
    <h1 class="text-xl font-bold text-gray-800">@yield('page-title')</h1>
    @if(session('success'))
    <div class="bg-green-50 border border-green-300 rounded-xl p-4 text-green-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="bg-red-50 border border-red-300 rounded-xl p-4 text-red-800 text-sm">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
