@foreach ($rows as $row)
    @php($budgetItem = $row['item'])
    @php($amount = (float) $budgetItem->budget_amount)
    @php($realized = (float) $budgetItem->realization_amount)
    @php($percent = $amount > 0 ? ($realized / $amount) * 100 : 0)
    <tr data-budget-row data-budget-id="{{ $budgetItem->id }}" data-budget-depth="{{ $depth }}" data-budget-ancestors="{{ implode(',', $ancestors) }}">
        <td>{{ $budgetItem->code ?: '—' }}</td>
        <th scope="row" data-depth="{{ min(4, $depth) }}">
            @if ($row['children'])<button class="tree-toggle" type="button" data-budget-toggle="{{ $budgetItem->id }}" aria-expanded="true" aria-label="Tutup rincian {{ $budgetItem->name }}">−</button>@else<span class="tree-toggle-placeholder"></span>@endif
            {{ $budgetItem->name }}
        </th>
        <td class="numeric">Rp {{ number_format($amount, 0, ',', '.') }}</td>
        <td class="numeric">Rp {{ number_format($realized, 0, ',', '.') }}</td>
        <td><div class="progress-cell"><progress max="100" value="{{ min(100, max(0, $percent)) }}" aria-label="Realisasi {{ $budgetItem->name }} {{ number_format($percent, 1, ',', '.') }} persen"></progress><span>{{ number_format($percent, 1, ',', '.') }}%</span></div></td>
    </tr>
    @if ($row['children'])
        @include('public.partials.budget-rows', ['rows' => $row['children'], 'depth' => $depth + 1, 'ancestors' => [...$ancestors, $budgetItem->id]])
    @endif
@endforeach
