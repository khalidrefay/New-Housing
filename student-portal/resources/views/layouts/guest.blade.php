<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — نظام السكن الجامعي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        * { font-family: 'Cairo', sans-serif; }
        .field { @apply w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-slate-400; }
        .lbl { @apply block text-sm font-medium text-gray-700 mb-1; }
        .err { @apply text-red-600 text-xs mt-1; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
<main class="w-full max-w-lg bg-white rounded-2xl shadow-lg border border-gray-200 p-6 sm:p-8">
    <h1 class="text-xl font-bold text-gray-800 text-center">@yield('title')</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6 text-center">@yield('subtitle')</p>
    @if(session('success'))<div class="bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg p-3 mb-4">{{ session('success') }}</div>@endif
    @yield('content')
</main>
</body>
</html>
