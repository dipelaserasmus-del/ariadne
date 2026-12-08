{{-- the search: words, number, year, dates, folder (every word must be found; accents and capitals do not matter) --}}
<form action="{{ route('search') }}" method="get" class="row g-2 align-items-end mb-3 no-print" id="search-form">
    <div class="col-12 col-lg-5">
        <label class="form-label small mb-1" for="q">Λέξεις ή αριθμός πρωτοκόλλου</label>
        <input class="form-control" type="search" id="q" name="q" value="{{ $criteria['q'] ?? '' }}" placeholder="π.χ. άδεια εκπαιδευτικού, 123, 123/2019" autofocus>
    </div>
    <div class="col-6 col-lg-1">
        <label class="form-label small mb-1" for="year">Έτος</label>
        <select class="form-select" id="year" name="year">
            <option value="">όλα</option>
            @foreach (array_keys($years) as $y)<option value="{{ $y }}" @selected(($criteria['year'] ?? null) == $y)>{{ $y }}</option>@endforeach
        </select>
    </div>
    <div class="col-6 col-lg-2">
        <label class="form-label small mb-1" for="from">Από</label>
        <input class="form-control" type="date" id="from" name="from" value="{{ $criteria['from'] ?? '' }}">
    </div>
    <div class="col-6 col-lg-2">
        <label class="form-label small mb-1" for="to">Έως</label>
        <input class="form-control" type="date" id="to" name="to" value="{{ $criteria['to'] ?? '' }}">
    </div>
    <div class="col-6 col-lg-1">
        <label class="form-label small mb-1" for="folder">Φάκελος</label>
        <select class="form-select" id="folder" name="folder">
            <option value="">όλοι</option>
            @foreach ($folders as $f)<option @selected(($criteria['folder'] ?? '') === $f)>{{ $f }}</option>@endforeach
        </select>
    </div>
    @if (($criteria['years'] ?? '') !== '')
        {{-- AR05: the years ΘΗΣΕΑΣ's link asked for stay in the next search --}}
        <input type="hidden" name="years" value="{{ $criteria['years'] }}">
    @endif
    <div class="col-12 col-lg-1"><button class="btn btn-primary w-100" type="submit">Αναζήτηση</button></div>
</form>
