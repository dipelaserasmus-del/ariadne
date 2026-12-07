{{-- ΑΡΙΑΔΝΗ: every page. Read-only archive of old protocol years; nothing from the internet (the styles are local). --}}
<!DOCTYPE html>
<html lang="el">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · ΑΡΙΑΔΝΗ</title>
<link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/ariadne.css') }}">
</head>
<body>
<nav class="navbar navbar-expand bg-ariadne navbar-dark no-print">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('home') }}">
            <span class="fw-semibold">ΑΡΙΑΔΝΗ</span>
            <small class="d-block brand-sub">{{ $organization ?? null ?: 'Αρχείο πρωτοκόλλου' }} · μόνο για ανάγνωση</small>
        </a>
        <form class="d-flex ms-auto top-search" role="search" action="{{ route('search') }}" method="get">
            <input class="form-control form-control-sm" type="search" name="q" value="{{ request('q') }}" placeholder="Αναζήτηση σε όλα τα έτη" aria-label="Αναζήτηση">
        </form>
        <ul class="navbar-nav ms-2">
            <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Έτη</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('status') }}">Κατάσταση</a></li>
        </ul>
    </div>
</nav>
<div class="print-only print-head">{{ $organization ?? null ?: 'Αρχείο πρωτοκόλλου' }} — ΑΡΙΑΔΝΗ, αρχείο πρωτοκόλλου (μόνο για ανάγνωση)</div>
@if ($warning = \App\Archive\CopyCheck::warning())
    <div class="alert alert-warning rounded-0 py-1 mb-0 no-print" id="check-warning">{{ $warning }} <a href="{{ route('status') }}">Κατάσταση</a></div>
@endif
<main class="container-fluid py-3">
@yield('content')
</main>
</body>
</html>
