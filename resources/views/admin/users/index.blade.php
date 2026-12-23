@extends('layouts.admin')
@section('title', 'المستخدمون')
@section('page-title', 'إدارة المستخدمين')

@section('content')

@if(session('success'))
<div class="bg-green-50 border border-green-300 rounded-xl p-4 mb-6 flex items-center gap-3">
    <span><x-icon name="check" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/></span>
    <p class="text-green-800">{{ session('success') }}</p>
</div>
@endif

<div class="flex justify-between items-center mb-6">
    <form method="GET" class="flex gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالاسم أو البريد..."
               class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 w-56">
        <select name="role" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            <option value="">جميع الأدوار</option>
            <option value="super_admin" {{ request('role')==='super_admin' ? 'selected' : '' }}>سوبر أدمن</option>
            <option value="housing_admin" {{ request('role')==='housing_admin' ? 'selected' : '' }}>مشرف سكن</option>
            <option value="finance" {{ request('role')==='finance' ? 'selected' : '' }}>الإدارة المالية</option>
            <option value="supervisor" {{ request('role')==='supervisor' ? 'selected' : '' }}>مشرف عمارة</option>
        </select>
        <select name="branch_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            <option value="">كل الفروع</option>
            @foreach($branches as $br)
            <option value="{{ $br->id }}" {{ request('branch_id')==$br->id ? 'selected' : '' }}>{{ $br->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 rounded-lg text-sm">فلتر</button>
    </form>
    <a href="{{ route('admin.users.create') }}"
       class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium flex items-center gap-2">
        <x-icon name="plus" class="w-4 h-4 inline-block ml-1.5 align-text-bottom"/>مستخدم جديد
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="text-right px-4 py-3 font-medium text-gray-600">المستخدم</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الدور</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الفرع</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">الحالة</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">آخر دخول</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">إجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-700 font-bold text-sm">
                                {{ mb_substr($user->name, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-medium text-gray-800">{{ $user->name }}</p>
                                <p class="text-xs text-gray-400">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @foreach($user->roles as $role)
                        <span class="text-xs px-2 py-0.5 rounded-full
                            {{ $role->name === 'super_admin' ? 'bg-purple-100 text-purple-700' :
                               ($role->name === 'housing_admin' ? 'bg-blue-100 text-blue-700' : 'bg-teal-100 text-teal-700') }}">
                            {{ $user->role_name_arabic }}
                        </span>
                        @endforeach
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">{{ $user->branch?->name ?? 'كل الفروع' }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $user->is_active ? 'نشط' : 'معطّل' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-xs">
                        {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'لم يسجل دخول' }}
                    </td>
                    <td class="px-4 py-3">
                        @if($user->id !== auth()->id())
                        <div class="flex gap-2">
                            <a href="{{ route('admin.users.edit', $user) }}"
                               class="text-xs text-blue-600 hover:underline">تعديل</a>
                            <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button class="text-xs {{ $user->is_active ? 'text-red-500 hover:underline' : 'text-green-600 hover:underline' }}">
                                    {{ $user->is_active ? 'تعطيل' : 'تفعيل' }}
                                </button>
                            </form>
                        </div>
                        @else
                        <span class="text-xs text-gray-300">أنت</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-16 text-center text-gray-400">
                        <x-icon name="users" class="w-10 h-10 mx-auto mb-3 text-gray-300"/>
                        <p>لا يوجد مستخدمون</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">{{ $users->withQueryString()->links() }}</div>
    @endif
</div>
@endsection
