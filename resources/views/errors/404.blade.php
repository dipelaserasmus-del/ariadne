@extends('layout')
@section('title', 'Σφάλμα 404')
@section('content')
<h1 class="h4">{{ $exception?->getMessage() ?: 'Δεν βρέθηκε.' }}</h1>
<p><a href="{{ route('home') }}">Στην αρχή του αρχείου</a></p>
@endsection
