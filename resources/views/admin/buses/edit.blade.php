@extends('layouts.app')

@section('title', 'Edit Bus')

@section('content')
<div class="container" style="max-width: 760px;">
    <h1 class="h3 mb-4">Edit Bus <span class="text-muted fs-5">{{ $bus->name }}</span></h1>
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ route('admin.buses.update', $bus) }}">
            @method('PUT')
            @include('admin.buses._form')
        </form>
    </div></div>
</div>
@endsection
