@extends('layouts.app')

@section('title', __('Chats'))
@section('page-title', __('Chats'))

@section('content')
    @include('pages.shared.inbox')
@endsection