@extends('errors.layout')

@section('code', '500')
@section('title', 'Something went wrong on our side.')
@section('message', 'Our team has been alerted. Please try again in a minute. If you were paying, check your invoice before you pay again.')
@section('actions')
    <a class="btn btn-lime" href="{{ url()->current() }}">Try again</a>
    <a class="btn btn-outline" href="{{ url('/') }}">Homepage</a>
@endsection
