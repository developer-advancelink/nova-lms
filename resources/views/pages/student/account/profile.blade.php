@extends('layouts.app')

@section('title', __('Profile'))
@section('page-title', __('Profile'))

@section('content')
    {{-- The whole page lives in pages/shared/account.blade.php. The three
         role views were byte-identical copies of each other, so the layout
         had to be changed in three places or in none. --}}
    @include('pages.shared.account')
@endsection
