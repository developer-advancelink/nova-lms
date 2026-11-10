@extends('layouts.app')

@section('title', 'Profile')
@section('page-title', 'Profile')

@section('content')
    {{-- The whole page lives in pages/shared/account.blade.php. The three
         role views were byte-identical copies of each other, so the layout
         had to be changed in three places or in none. --}}
    @include('pages.shared.account')
@endsection
