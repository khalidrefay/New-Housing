@extends(auth()->user()->isSupervisor() ? 'layouts.supervisor' : 'layouts.admin')
@section('title', 'الإشعارات')
@section('page-title', 'الإشعارات')

@section('content')
@if(auth()->user()->unreadNotifications()->exists())
<form method="POST" action="{{ route('notifications.read-all') }}" class="mb-4">@csrf<button class="text-sm text-blue-600 hover:underline">تعليم الكل كمقروء</button></form>
@endif
<div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
    @forelse($notifications as $n)
    <a href="{{ route('notifications.open', $n->id) }}" class="block px-5 py-4 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-blue-50/60' }}">
        <p class="text-sm {{ $n->read_at ? 'text-gray-700' : 'font-bold text-gray-900' }}">{{ $n->data['title'] ?? '' }}</p>
        <p class="text-sm text-gray-600 mt-0.5">{{ $n->data['body'] ?? '' }}</p>
        <p class="text-xs text-gray-400 mt-1">{{ $n->created_at->diffForHumans() }}</p>
    </a>
    @empty
    <p class="px-5 py-12 text-center text-sm text-gray-400">لا توجد إشعارات</p>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
