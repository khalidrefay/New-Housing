@extends('layouts.admin')
@section('title', 'حقول نموذج التقديم')
@section('page-title', 'حقول نموذج التقديم')

@section('content')
<div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6 text-sm text-blue-800 leading-relaxed">
    <p>هذه هي الحقول التي تظهر للطالب في استمارة التقديم. <strong>المفتاح</strong> هو اسم الحقل داخل بيانات الطلب، وهو نفسه المستخدم في معايير القبول.</p>
    <p class="mt-1">الحقول <strong>المحمية</strong> (مثل الرقم القومي) لا تُحذف ولا تُعطَّل. هذه الحقول مشتركة بين كل الفروع.</p>
</div>

@can('form-fields.manage')
<div class="mb-6">
    <a href="{{ route('admin.form-fields.create') }}" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">إضافة حقل</a>
</div>
@endcan

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-200">
                <th class="text-right px-4 py-3 font-medium text-gray-600 w-24">الترتيب</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الحقل</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">المفتاح</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">النوع</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">إجباري</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">الحالة</th>
                @can('form-fields.manage')<th class="text-right px-4 py-3 font-medium text-gray-600">إجراء</th>@endcan
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100" id="fields">
            @forelse($fields as $f)
            <tr class="{{ $f->is_active ? '' : 'opacity-50' }}" data-id="{{ $f->id }}" @can('form-fields.manage') draggable="true" @endcan>
                <td class="px-4 py-3">
                    @can('form-fields.manage')
                    <div class="flex gap-1 items-center">
                        <span class="cursor-move text-gray-400 px-1" title="اسحب لإعادة الترتيب">⠿</span>
                        @foreach(['up' => '↑', 'down' => '↓'] as $dir => $arrow)
                        <form method="POST" action="{{ route('admin.form-fields.move', $f) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="direction" value="{{ $dir }}">
                            <button class="w-7 h-7 border border-gray-300 rounded hover:bg-gray-50 text-gray-600">{{ $arrow }}</button>
                        </form>
                        @endforeach
                    </div>
                    @else {{ $f->sort_order }} @endcan
                </td>
                <td class="px-4 py-3 font-medium text-gray-800">
                    {{ $f->label }}
                    @if($f->is_protected)<span class="mr-2 text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">محمي</span>@endif
                </td>
                <td class="px-4 py-3 text-gray-500 font-mono text-xs" dir="ltr">{{ $f->name }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $f->type_arabic }}</td>
                <td class="px-4 py-3">{{ $f->is_required ? 'نعم' : 'لا' }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $f->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $f->is_active ? 'فعّال' : 'معطّل' }}</span>
                </td>
                @can('form-fields.manage')
                <td class="px-4 py-3">
                    <div class="flex gap-2 items-center">
                        <a href="{{ route('admin.form-fields.edit', $f) }}" class="text-blue-600 hover:underline text-xs">تعديل</a>
                        @unless($f->is_protected)
                        <form method="POST" action="{{ route('admin.form-fields.toggle', $f) }}">@csrf @method('PATCH')
                            <button class="text-xs text-gray-600 hover:underline">{{ $f->is_active ? 'تعطيل' : 'تفعيل' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.form-fields.destroy', $f) }}" onsubmit="return confirm('{{ $usage[$f->id] ? 'تحذير: هذا الحقل به بيانات في ' . $usage[$f->id] . ' طلب، ولن يظهر للطلاب بعد الحذف. متابعة؟' : 'حذف هذا الحقل؟' }}')">@csrf @method('DELETE')
                            <input type="hidden" name="confirmed" value="1">
                            <button class="text-xs text-red-600 hover:underline">حذف</button>
                        </form>
                        @endunless
                    </div>
                </td>
                @endcan
            </tr>
            @empty
            <tr><td colspan="7" class="px-4 py-16 text-center text-gray-400">لا توجد حقول بعد</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@can('form-fields.manage')
<script>
// السحب والإفلات (الأسهم ↑↓ تبقى بديلاً للّمس ولوحة المفاتيح)
const body = document.getElementById('fields');
let dragged = null, before = '';
const order = () => [...body.querySelectorAll('tr[data-id]')].map(r => +r.dataset.id);
body.addEventListener('dragstart', e => { dragged = e.target.closest('tr[data-id]'); before = order().join(); dragged?.classList.add('bg-blue-50'); });
body.addEventListener('dragover', e => {
    const row = e.target.closest('tr[data-id]');
    if (!dragged || !row) return;
    e.preventDefault();
    if (row === dragged) return;
    const r = row.getBoundingClientRect();
    body.insertBefore(dragged, e.clientY > r.top + r.height / 2 ? row.nextSibling : row);
});
body.addEventListener('dragend', async () => {
    dragged?.classList.remove('bg-blue-50');
    dragged = null;
    if (order().join() === before) return;
    const res = await fetch('{{ route('admin.form-fields.reorder') }}', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
        body: JSON.stringify({order: order()}),
    }).catch(() => null);
    if (!res?.ok) { alert('تعذّر حفظ الترتيب'); location.reload(); }
});
</script>
@endcan
@endsection
