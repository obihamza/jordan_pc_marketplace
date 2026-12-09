@extends('layouts.seller')

@section('title', 'Orders')

@section('content')
@include('partials.page-header', ['title' => 'Orders'])

<h2 class="h5">Sales <span class="text-muted fs-6">(orders containing my products)</span></h2>
<p class="text-muted small">Click the arrow on an order to see your items in it and update their status.</p>
@include('partials.orders-table', ['orders' => $sales, 'showBuyer' => true, 'itemsFor' => auth()->id(), 'canUpdateItems' => true, 'key' => 'sales'])

<h2 class="h5 mt-5">My purchases</h2>
@include('partials.orders-table', ['orders' => $purchases, 'key' => 'purchases'])
@endsection
