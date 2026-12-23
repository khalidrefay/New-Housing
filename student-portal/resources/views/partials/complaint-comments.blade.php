<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
    <h3 class="font-semibold text-gray-700 mb-4">المتابعة والتعليقات</h3>
    @forelse($complaint->comments as $c)
    <div class="mb-3 rounded-lg p-3 text-sm {{ $c->user_id === auth()->id() ? 'bg-slate-100' : 'bg-gray-50 border border-gray-100' }}">
        <p class="text-xs text-gray-500 mb-1"><strong class="text-gray-700">{{ $c->author?->name ?? '—' }}</strong> ({{ $c->author?->role_name_arabic }}) · {{ $c->created_at->format('Y-m-d H:i') }}</p>
        <p class="text-gray-800 whitespace-pre-line">{{ $c->body }}</p>
    </div>
    @empty
    <p class="text-sm text-gray-400 mb-3">لا توجد تعليقات بعد.</p>
    @endforelse
    @can('comment', $complaint)
    <form method="POST" action="{{ route('student.complaints.comments.store', $complaint) }}" class="mt-4 space-y-2">
        @csrf
        <textarea name="body" rows="2" required maxlength="2000" placeholder="اكتب تعليقاً..." aria-label="تعليق جديد" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm">{{ old('body') }}</textarea>
        @error('body')<p class="text-red-600 text-xs">{{ $message }}</p>@enderror
        <button class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium">إضافة تعليق</button>
    </form>
    @endcan
</div>
