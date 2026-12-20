@extends('errors.layout')

@section('code', '503')
@section('title', 'We are doing some quick maintenance.')
@section('message', 'The site will be back shortly. Your websites, email and servers keep running while we work.')
@section('actions')
    <a class="btn btn-lime" href="{{ url()->current() }}">Try again</a>
@endsection
