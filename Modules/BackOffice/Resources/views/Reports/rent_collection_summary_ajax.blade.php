@php $totalIncome = 0; $totalCollected = 0; @endphp
@forelse($rows as $i => $row)
@php $totalIncome += $row->income; $totalCollected += $row->collected; @endphp
<tr>
    <td>{{ $i + 1 }}</td>
    <td>{{ $row->building_name }} <small class="text-muted">({{ $row->building_code }})</small></td>
    <td>{{ $row->management_types_name ?: '-' }}</td>
    <td>{{ $row->are_names ?: '-' }}</td>
    <td>{{ $monthLabel }}</td>
    <td class="num">{{ number_format($row->income, 3) }}</td>
    <td class="num">{{ number_format($row->collected, 3) }}</td>
</tr>
@empty
<tr><td colspan="7" align="center"><p>No rent activity for {{ $monthLabel }}</p></td></tr>
@endforelse
@if(count($rows))
<tr style="font-weight:700;background:#f7fdfb">
    <td></td>
    <td>Total ({{ count($rows) }} buildings)</td>
    <td></td>
    <td></td>
    <td>{{ $monthLabel }}</td>
    <td class="num">{{ number_format($totalIncome, 3) }}</td>
    <td class="num">{{ number_format($totalCollected, 3) }}</td>
</tr>
@endif
