@extends('layouts.app')

@section('title', 'Tambah Bus')

@section('content')
<div class="container" style="max-width: 760px;">
    <h1 class="h3 mb-4">Tambah Bus</h1>
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ route('admin.buses.store') }}">
            @include('admin.buses._form')
        </form>
    </div></div>
</div>
@endsection
