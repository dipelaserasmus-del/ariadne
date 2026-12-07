@extends('layout')
@section('title', 'Διαγραμμένα '.$p->year)
@section('content')
@php $show = \App\Archive\Show::class; @endphp
<a class="btn btn-sm btn-link no-print" href="{{ route('year', $p->year) }}">‹ {{ $p->year }}</a>
<h1 class="h4">Διαγραμμένα πρωτόκολλα του {{ $p->year }}</h1>
<p class="text-body-secondary">Πρωτόκολλα που είχαν διαγραφεί (βρίσκονταν στον κάδο) όταν γράφτηκε το έτος στο αρχείο.</p>
<table class="table table-sm align-middle" id="deleted">
    <thead class="table-light"><tr><th>Αρ.</th><th>Ημ/νία</th><th>Φάκελος</th><th>Θέμα</th><th>Διαγράφηκε</th><th>Αρχεία</th></tr></thead>
    <tbody>
    @forelse ($deleted as $d)
        <tr>
            <td>{{ $d['number'] }}</td><td class="text-nowrap">{{ $show::date($d['date']) }}</td><td>{{ $d['folder'] }}</td><td>{{ $d['subject'] }}</td>
            <td>{{ $show::time($d['deleted_at']) }}{{ $d['deleted_by'] ? ' από '.$d['deleted_by'] : '' }}</td>
            <td>
                @foreach ($files[$d['id']] ?? [] as $f)<a href="{{ route('file', [$p->year, $f['id']]) }}" target="_blank" rel="noopener">{{ $f['name'] }}</a><br>@endforeach
                @foreach ($missing[$d['id']] ?? [] as $m)<span class="text-warning-emphasis">{{ $m['name'] }} (έλειπε)</span><br>@endforeach
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">Κανένα.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
