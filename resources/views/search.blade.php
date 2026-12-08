@extends('layout')
@section('title', 'Αναζήτηση')
@section('content')
<h1 class="h4">Αναζήτηση στο αρχείο</h1>
@include('_search-form')
@if (($criteria['years'] ?? '') !== '')
    {{-- AR05: ΘΗΣΕΑΣ's link searches only the years it no longer holds --}}
    <p class="small text-body-secondary" id="search-years">Μόνο στα έτη: {{ implode(', ', \App\Archive\Search::years($criteria['years'])) ?: '—' }}</p>
@endif
@php $show = \App\Archive\Show::class; @endphp
@if ($results->total() === 0)
    <p class="text-body-secondary" id="no-results">{{ ($criteria['q'] ?? '') === '' && ! $criteria['from'] && ! $criteria['to'] && ! $criteria['folder'] ? 'Γράψτε τι ψάχνετε.' : 'Κανένα αποτέλεσμα.' }}</p>
@else
    <p class="text-body-secondary" id="result-count">{{ $show::count($results->total()) }} {{ $results->total() === 1 ? 'αποτέλεσμα' : 'αποτελέσματα' }}@if ($capped) · πολλά· στενέψτε την αναζήτηση (έτος, ημερομηνίες, φάκελος)@endif</p>
    <table class="table table-sm table-hover align-middle" id="results">
        <thead class="table-light"><tr><th>Αρ.</th><th>Ημ/νία</th><th>Φάκελος</th><th>Θέμα</th><th>Αρχή έκδοσης / Απευθύνεται</th><th class="text-end">Αρχεία</th></tr></thead>
        <tbody>
        @foreach ($results as $r)
            <tr class="result-row">
                <td class="text-nowrap"><a href="{{ route('protocol', [$r['year'], $r['number']]) }}">{{ $r['number'] }}/{{ $r['year'] }}</a></td>
                <td class="text-nowrap">{{ $show::date($r['date']) }}</td>
                <td>{{ $r['folder'] }}</td>
                <td>{{ $r['subject'] }}</td>
                <td>{{ $r['from_to'] }}</td>
                <td class="text-end">{{ $r['files'] ?: '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $results->links('pagination::bootstrap-5') }}
@endif
@endsection
