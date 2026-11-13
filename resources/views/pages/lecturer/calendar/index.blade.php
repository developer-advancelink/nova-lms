@extends('layouts.app')

@section('title', __('Calendar'))
@section('page-title', __('Calendar'))

@section('content')
    @include('pages.shared.calendar')
@endsection