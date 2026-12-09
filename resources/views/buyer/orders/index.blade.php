@extends('layouts.app')

@section('title', 'My orders')

@section('content')
@include('partials.page-header', ['title' => 'My orders'])
<p class="text-muted small">Click the arrow on an order to see the items in it.</p>
@include('partials.orders-table', ['orders' => $orders])
@endsection
