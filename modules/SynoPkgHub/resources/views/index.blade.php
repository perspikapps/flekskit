@extends('synopkg::layouts.master')

@section('content')
    <h1>Hello World</h1>

    <p>Module: {!! config('synopkg.name') !!}</p>
@endsection
