@extends('layout')
@section('title', 'Μητρώο '.\App\Archive\Show::month($month))
@section('content')
@php $show = \App\Archive\Show::class; @endphp
<nav class="d-flex flex-wrap gap-1 mb-2 no-print" id="months">
    <a class="btn btn-sm btn-link" href="{{ route('year', $p->year) }}">‹ {{ $p->year }}</a>
    @foreach ($months as $m)<a @class(['btn btn-sm', 'btn-secondary' => $m === $month, 'btn-outline-secondary' => $m !== $month]) href="{{ route('month', [$p->year, $m]) }}">{{ $show::month($m) }}</a>@endforeach
</nav>
<div class="d-flex align-items-center gap-2">
    <h1 class="h4 me-auto">Βιβλίο πρωτοκόλλου {{ $p->year }}: {{ $show::month($month) }}</h1>
    <button type="button" class="btn btn-sm btn-outline-primary no-print" onclick="window.print()">Εκτύπωση</button>
</div>
<p class="text-body-secondary">{{ count($rows) }} πρωτόκολλα.</p>
<table class="table table-sm align-middle" id="register">
    <thead class="table-light"><tr><th>Αρ.</th><th>Ημ/νία</th><th>Φάκελος</th><th>Θέμα</th><th>Αρχή έκδοσης / Απευθύνεται</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr><td><a href="{{ route('protocol', [$p->year, $r['number']]) }}">{{ $r['number'] }}</a></td><td class="text-nowrap">{{ $show::date($r['date']) }}</td>
            <td>{{ $r['folder'] }}</td><td>{{ $r['subject'] }}</td><td>{{ $r['in_authority'] ?: $r['out_to'] }}</td></tr>
    @endforeach
    </tbody>
</table>
@endsection
