@extends('errors.layout')

@section('code', '419')
@section('title', 'Your session expired.')
@section('message', 'For your security, forms time out after a while. Go back, refresh the page and try again. Nothing was charged.')
@section('actions')
    <a class="btn btn-lime" href="{{ url()->previous() }}">Go back and try again</a>
    <a class="btn btn-outline" href="{{ url('/') }}">Homepage</a>
@endsection
