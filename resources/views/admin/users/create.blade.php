@extends('layouts.admin')
@section('title', 'إضافة مستخدم')
@section('page-title', 'إضافة مستخدم جديد')

@section('content')
<div class="max-w-2xl mx-auto">
<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="space-y-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الاسم الكامل <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">البريد الإلكتروني <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">رقم الهاتف</label>
                <input type="text" name="phone" value="{{ old('phone') }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div id="branch-field">
                <label class="block text-sm font-medium text-gray-700 mb-1">الفرع <span class="text-red-500">*</span></label>
                <select name="branch_id" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="">— كل الفروع (سوبر أدمن فقط) —</option>
                    @foreach($branches as $br)
                    <option value="{{ $br->id }}" {{ old('branch_id')==$br->id ? 'selected' : '' }}>{{ $br->name }}</option>
                    @endforeach
                </select>
                @error('branch_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الدور <span class="text-red-500">*</span></label>
                <select name="role" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="">اختر الدور</option>
                    <option value="housing_admin" {{ old('role')==='housing_admin' ? 'selected' : '' }}>مشرف سكن (Housing Admin)</option>
                    <option value="finance" {{ old('role')==='finance' ? 'selected' : '' }}>الإدارة المالية</option>
                    <option value="supervisor" {{ old('role')==='supervisor' ? 'selected' : '' }}>مشرف عمارة (Supervisor)</option>
                    @role('super_admin')
                    <option value="super_admin" {{ old('role')==='super_admin' ? 'selected' : '' }}>سوبر أدمن</option>
                    @endrole
                </select>
                @error('role')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <span class="block text-sm font-medium text-gray-700 mb-1">العمارات المُسندة (للمشرف فقط)</span>
                <div class="border border-gray-300 rounded-lg p-3 max-h-48 overflow-y-auto space-y-1.5">
                    @forelse($buildings as $b)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="building_ids[]" value="{{ $b->id }}" @checked(in_array($b->id, old('building_ids', [])))>
                        {{ $b->branch?->name }} — {{ $b->name }}
                        @if($b->supervisor)<span class="text-xs text-gray-400">(المشرف الحالي: {{ $b->supervisor->name }})</span>@endif</label>
                    @empty
                    <p class="text-xs text-gray-400">لا توجد عمارات بعد</p>
                    @endforelse
                </div>
                <p class="text-xs text-gray-500 mt-1">تُسند فقط عمارات نفس فرع المشرف.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">الجنس <span class="text-red-500">*</span></label>
                <div class="flex gap-4">
                    @foreach(['male'=>'ذكر 🧑','female'=>'أنثى 👩'] as $val=>$label)
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="gender" value="{{ $val }}" {{ old('gender')===$val ? 'checked' : '' }} class="text-blue-600">
                        <span class="text-sm">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
                @error('gender')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">كلمة المرور <span class="text-red-500">*</span></label>
                <input type="password" name="password" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
                @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تأكيد كلمة المرور <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirmation" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit"
                    class="flex-1 bg-slate-800 hover:bg-slate-900 text-white py-2.5 rounded-lg font-medium">
                إضافة المستخدم
            </button>
            <a href="{{ route('admin.users.index') }}"
               class="flex-1 text-center border border-gray-300 text-gray-700 py-2.5 rounded-lg hover:bg-gray-50">
                إلغاء
            </a>
        </div>
    </form>
</div>
</div>
@endsection
