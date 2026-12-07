@extends('layout')
@section('title', 'Πρωτόκολλο '.$row['number'].'/'.$p->year)
@section('content')
@php $show = \App\Archive\Show::class; $live = array_filter($files, fn ($f) => $f['deleted_at'] === null); $trashed = array_filter($files, fn ($f) => $f['deleted_at'] !== null); @endphp
<nav class="d-flex flex-wrap gap-2 mb-2 no-print">
    <a class="btn btn-sm btn-link" href="{{ route('year', $p->year) }}">‹ {{ $p->year }}</a>
    @if ($row['date'])<a class="btn btn-sm btn-outline-secondary" href="{{ route('month', [$p->year, substr($row['date'], 0, 7)]) }}">Ο μήνας</a>@endif
    @if ($neighbours['previous'])<a class="btn btn-sm btn-outline-secondary" href="{{ route('protocol', [$p->year, $neighbours['previous']]) }}">‹ Προηγούμενο</a>@endif
    @if ($neighbours['next'])<a class="btn btn-sm btn-outline-secondary" href="{{ route('protocol', [$p->year, $neighbours['next']]) }}">Επόμενο ›</a>@endif
    <button type="button" class="btn btn-sm btn-outline-primary ms-auto" onclick="window.print()">Εκτύπωση</button>
</nav>
<h1 class="h4">Πρωτόκολλο {{ $row['number'] }}/{{ $p->year }}</h1>
<table class="table table-sm fields" id="fields">
    @foreach ($labels as $column => $label)
        @continue($column === 'number' || ! array_key_exists($column, $row) || $row[$column] === null || $row[$column] === '')
        <tr><th>{{ $label }}</th><td>{{ $show::value($column, $row[$column]) }}</td></tr>
    @endforeach
</table>

<h2 class="h5">Συνημμένα</h2>
@if ($live)
    <ul id="files">
        @foreach ($live as $f)
            <li><a href="{{ route('file', [$p->year, $f['id']]) }}" target="_blank" rel="noopener">{{ $f['name'] }}</a>
                <span class="text-body-secondary small">({{ $show::size((int) $f['size']) }}{{ $f['ada'] ? ', ΑΔΑ '.$f['ada'] : '' }})</span></li>
        @endforeach
    </ul>
@else
    <p class="text-body-secondary">Κανένα.</p>
@endif
@if ($trashed)
    <h3 class="h6 text-body-secondary">Στον κάδο όταν γράφτηκε στο αρχείο</h3>
    <ul id="trashed-files" class="text-body-secondary">
        @foreach ($trashed as $f)
            <li><a class="link-secondary" href="{{ route('file', [$p->year, $f['id']]) }}" target="_blank" rel="noopener">{{ $f['name'] }}</a>
                <span class="small">(διαγράφηκε {{ $show::time($f['deleted_at']) }}{{ $f['deleted_by'] ? ' από '.$f['deleted_by'] : '' }})</span></li>
        @endforeach
    </ul>
@endif
@if ($missing)
    <div class="alert alert-warning py-1" id="missing-files">Έλειπαν ήδη από την εφαρμογή όταν γράφτηκε το έτος: {{ implode(', ', array_column($missing, 'name')) }}.</div>
@endif
@if ($deletedAs)
    <div class="alert alert-secondary py-1">Με τον ίδιο αριθμό υπήρχε και πρωτόκολλο που διαγράφηκε: <a href="{{ route('deleted', $p->year) }}">διαγραμμένα του {{ $p->year }}</a>.</div>
@endif

@if ($history)
    <h2 class="h5 mt-3">Ιστορικό</h2>
    <table class="table table-sm" id="history">
        <thead class="table-light"><tr><th>Πότε</th><th>Ποιος</th><th>Τι</th></tr></thead>
        <tbody>
        @foreach ($history as $h)
            <tr><td class="text-nowrap">{{ $show::time($h['at']) }}</td><td>{{ $h['user'] }}</td><td>{{ $h['label'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
