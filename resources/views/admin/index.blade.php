@extends('layouts.admin')
@section('content')
    @include('admin.dashboard')
    @include('admin.assignments')
    @include('admin.collections')
    @include('admin.drivers')
    @include('admin.tricycles')
    @include('admin.maintenance')
    @include('admin.reports')
    @include('admin.import')
    @include('admin.activity')
@endsection
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
