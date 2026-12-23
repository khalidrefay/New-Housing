{{-- شارة حالة: <x-status :color="$model->status_color">النص</x-status> --}}
@props(['color' => 'gray'])
@php $map = ['green' => 'bg-green-100 text-green-700', 'red' => 'bg-red-100 text-red-700', 'yellow' => 'bg-yellow-100 text-yellow-700', 'blue' => 'bg-blue-100 text-blue-700']; @endphp
<span {{ $attributes->merge(['class' => 'inline-block text-xs font-medium px-3 py-1 rounded-full ' . ($map[$color] ?? 'bg-gray-100 text-gray-700')]) }}>{{ $slot }}</span>
