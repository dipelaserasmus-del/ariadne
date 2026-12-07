@extends('layout')
@section('title', 'Κατάσταση του αρχείου')
@section('content')
@php $show = \App\Archive\Show::class; @endphp
<h1 class="h4">Κατάσταση του αρχείου</h1>
<p>Φάκελος του αρχείου: <code>{{ $root }}</code>
    @if ($ready)<span class="text-success" id="archive-ready">διαθέσιμος (μόνο για ανάγνωση)</span>
    @else<span class="text-danger" id="archive-missing">δεν βρίσκεται: ο υπεύθυνος του διακομιστή ελέγχει το <code>ARCHIVE_DIR</code></span>@endif</p>
<table class="table table-sm align-middle" id="packages">
    <thead class="table-light"><tr><th>Έτος</th><th class="text-end">Πρωτόκολλα</th><th class="text-end">Αρχεία</th><th class="text-end">Μέγεθος</th><th>Γράφτηκε</th><th>Μορφή</th></tr></thead>
    <tbody>
    @foreach ($summaries as $y => $s)
        <tr><td><a href="{{ route('year', $y) }}">{{ $y }}</a></td><td class="text-end">{{ $show::count($s['summary']['protocols']) }}</td>
            <td class="text-end">{{ $show::count($s['summary']['files']) }}</td><td class="text-end">{{ $show::size($s['summary']['bytes']) }}</td>
            <td>{{ $show::time($s['meta']['created_at'] ?? '') }}</td><td>{{ $s['meta']['format'] ?? '' }}</td></tr>
    @endforeach
    @foreach ($problems as $y => $why)
        <tr class="table-warning"><td>{{ $y }}</td><td colspan="5">{{ $why }}</td></tr>
    @endforeach
    </tbody>
</table>
<p class="small text-body-secondary">Πλήρης έλεγχος κάθε αρχείου (ο υπεύθυνος του διακομιστή): <code>./ariadne.sh check</code>.</p>
@endsection
