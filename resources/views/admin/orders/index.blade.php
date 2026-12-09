@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
@include('partials.page-header', ['title' => 'Orders'])
<p class="text-muted small">Click the arrow on an order to see its items. Statuses are updated by the sellers, and each order status follows its items.</p>
@include('partials.orders-table', ['orders' => $orders, 'showBuyer' => true, 'showSeller' => true, 'canUpdateItems' => false, 'key' => 'all'])
@endsection
