@extends('layout')
@section('title', 'Αρχείο πρωτοκόλλου')
@section('content')
<h1 class="h4">Αρχείο πρωτοκόλλου: παλαιά έτη</h1>
<p class="text-body-secondary">Τα έτη που δεν χρησιμοποιούνται πια στο Ηλεκτρονικό Πρωτόκολλο. Μόνο για ανάγνωση: αναζήτηση,
    προβολή, λήψη και εκτύπωση. Τόνοι και κεφαλαία δεν μετράνε.</p>
@include('_search-form', ['criteria' => []])

@unless ($ready)
    <div class="alert alert-danger" id="archive-missing">Ο φάκελος του αρχείου δεν βρίσκεται. Ζητήστε από τον υπεύθυνο του
        διακομιστή να ελέγξει το <code>ARCHIVE_DIR</code>.</div>
@endunless

<h2 class="h5 mt-4">Έτη</h2>
@if ($years)
    <table class="table table-sm align-middle" id="years">
        <thead class="table-light"><tr><th>Έτος</th><th class="text-end">Πρωτόκολλα</th><th class="text-end">Αρχεία</th><th>Από – έως</th><th></th></tr></thead>
        <tbody>
        @foreach ($years as $y => $p)
            @php $s = $p->summary(); @endphp
            <tr class="year-row" data-year="{{ $y }}">
                <td class="fw-semibold"><a href="{{ route('year', $y) }}">{{ $y }}</a></td>
                <td class="text-end">{{ \App\Archive\Show::count($s['protocols']) }}</td>
                <td class="text-end">{{ \App\Archive\Show::count($s['files']) }} <span class="text-body-secondary small">({{ \App\Archive\Show::size($s['bytes']) }})</span></td>
                <td>{{ \App\Archive\Show::date($s['first']) }} – {{ \App\Archive\Show::date($s['last']) }}</td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('year', $y) }}">Μητρώο</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@elseif ($ready)
    <p class="text-body-secondary" id="no-years">Το αρχείο δεν έχει ακόμη κανένα έτος.</p>
@endif
@if ($problems)
    <div class="alert alert-warning" id="year-problems">
        <strong>Έτη που δεν διαβάζονται:</strong>
        <ul class="mb-0">@foreach ($problems as $y => $why)<li>{{ $y }}: {{ $why }}</li>@endforeach</ul>
    </div>
@endif
<p class="small text-body-secondary mt-4">Κάθε έτος ανοίγει και χωρίς αυτή την εφαρμογή: στον φάκελο του αρχείου, διπλό κλικ στο
    <code>index.html</code> του έτους.</p>
@endsection
