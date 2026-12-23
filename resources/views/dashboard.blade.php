@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Dashboard</h1>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Welcome to Dashboard</h3>
                </div>
                <div class="card-body">
                    <p>This is the dashboard of your application.</p>
                </div>
                <div class="card-footer">
                    <a href="{{ route('chat.index') }}" class="btn btn-primary">Buka AI Chat</a>
                </div>
            </div>
        </div>
    </div>
@endsection