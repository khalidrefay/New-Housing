@if($heading)<h2>{{ $heading }}</h2>@endif
@if($rows)
<table>
    <thead><tr>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach($rows as $row)
        <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
    @endforeach
    </tbody>
</table>
@else
<p style="color:#94a3b8">لا توجد بيانات</p>
@endif
