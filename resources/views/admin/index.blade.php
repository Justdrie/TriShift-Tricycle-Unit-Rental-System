@extends('layouts.admin')

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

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