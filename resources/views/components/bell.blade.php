@php $unread = auth()->user()->unreadNotifications()->count(); @endphp
<a href="{{ route('notifications.index') }}" class="relative text-gray-500 hover:text-gray-800" aria-label="الإشعارات{{ $unread ? " ({$unread} غير مقروء)" : '' }}" title="الإشعارات">
    <x-icon name="bell"/>
    @if($unread)<span class="absolute -top-1.5 -left-1.5 bg-red-500 text-white text-[10px] leading-4 min-w-4 px-1 rounded-full text-center">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
</a>
