@extends('layouts.app')
@section('title', 'Confirm order')
@section('content')
<div class="card order">
  <h2>Confirm your order</h2>
  <table>
    <tr><th>Item</th><td>{{ $data['quantity'] }} × {{ $product->product_name }} (₱{{ number_format($product->unit_price, 2) }} each)</td></tr>
    <tr><th>Delivery address</th><td>{{ $data['delivery_address'] }}</td></tr>
    <tr><th>Delivery date</th><td>{{ \Illuminate\Support\Carbon::parse($data['preferred_date'])->format('F j, Y') }}</td></tr>
    @if(! empty($data['remarks']))<tr><th>Note</th><td>{{ $data['remarks'] }}</td></tr>@endif
    <tr><th>Total</th><td><b>₱{{ number_format($total, 2) }}</b></td></tr>
  </table>
  <form method="post" action="{{ route('customer.order.store') }}" class="actions" style="margin-top:.8rem">@csrf
    <input type="hidden" name="product_id" value="{{ $data['product_id'] }}">
    <input type="hidden" name="quantity" value="{{ $data['quantity'] }}">
    <input type="hidden" name="delivery_address" value="{{ $data['delivery_address'] }}">
    <input type="hidden" name="preferred_date" value="{{ $data['preferred_date'] }}">
    <input type="hidden" name="remarks" value="{{ $data['remarks'] ?? '' }}">
    <button>Confirm Order</button>
    <a class="btn alt" href="{{ route('customer.order') }}">Back</a>
  </form>
</div>
@endsection
