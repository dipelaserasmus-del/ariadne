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
<h2 class="h5 mt-4" id="copies">Έλεγχος του αρχείου και του δεύτερου αντιγράφου</h2>
<p>Δεύτερο αντίγραφο: @if ($copyRoot)<code>{{ $copyRoot }}</code>@else<span class="text-danger" id="no-copy">δεν έχει οριστεί (ARCHIVE_COPY_DIR)</span>@endif.
    Κάθε {{ $checkDays }} ημέρες, το βράδυ ή τη νύχτα, ελέγχεται κάθε αρχείο κάθε έτους, στο αρχείο και στο αντίγραφο.</p>
@if ($checking)
    <p class="text-primary" id="check-running">Ένας έλεγχος τρέχει από {{ $show::time($checking['started_at']) }}.</p>
@endif
@if (! $check)
    <p class="text-body-secondary" id="check-never">Δεν έχει γίνει ακόμη έλεγχος.</p>
@else
    <p id="check-last">Τελευταίος έλεγχος: {{ $show::time($check['finished_at']) }}{{ ! empty($check['quick']) ? ' (μόνο μεγέθη)' : '' }} —
        @if ($check['ok'])<span class="text-success fw-semibold" id="check-ok">όλα σωστά</span>@else<span class="text-danger fw-semibold" id="check-failed">βρέθηκαν προβλήματα</span>@endif</p>
    @if (! empty($check['quick']))
        <p id="check-last-full">Τελευταίος πλήρης έλεγχος (κάθε αρχείο διαβάστηκε): @if ($full){{ $show::time($full['finished_at']) }} —
            @if ($full['ok'])<span class="text-success">όλα σωστά</span>@else<span class="text-danger">βρέθηκαν προβλήματα</span>@endif @else<span class="text-body-secondary">κανένας ακόμη</span>@endif</p>
    @endif
    @foreach ($check['problems'] as $p)<div class="alert alert-warning py-1 mb-1">{{ $p }}</div>@endforeach
    <table class="table table-sm align-middle" id="check-years">
        <thead class="table-light"><tr><th>Έτος</th><th>Αρχείο</th><th>Δεύτερο αντίγραφο</th><th>Προβλήματα</th></tr></thead>
        <tbody>
        @php $label = ['ok' => '✓', 'failed' => '✗ χαλασμένο', 'missing' => '✗ λείπει', 'different' => '✗ άλλο πακέτο', 'none' => '—']; @endphp
        @foreach ($check['years'] as $y => $e)
            <tr @class(['table-warning' => $e['problems']])><td>{{ $y }}</td><td>{{ $label[$e['archive']] ?? $e['archive'] }}</td>
                <td>{{ $label[$e['copy']] ?? $e['copy'] }}</td><td class="small">{!! implode('<br>', array_map('e', $e['problems'])) !!}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
<p class="small text-body-secondary">Ο υπεύθυνος του διακομιστή: <code>./ariadne.sh check-copies</code> (έλεγχος τώρα),
    <code>./ariadne.sh check</code> (μόνο το αρχείο). Τι κάνετε όταν κάτι δεν είναι σωστό: το εγχειρίδιο του διαχειριστή,
    «Keep the archive safe».</p>
@endsection
