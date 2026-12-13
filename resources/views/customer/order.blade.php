@extends('layouts.app')
@section('title', 'Order water')
@section('content')
<div class="card order">
  <div class="toolbar">
    <h2>Order water</h2>
    <span class="badge {{ $open ? 'good' : 'warn' }}" role="status">{{ $open ? '● We are OPEN' : '● We are CLOSED' }}</span>
  </div>

  @if(! $open)
    <p><small>Sorry, the store is closed right now. You can order again once we are open.</small></p>
  @elseif($products->isEmpty())
    <div class="empty">No products are available right now.</div>
  @else
  <form method="post" action="{{ route('customer.order.review') }}" class="grid">@csrf
    <div><label for="o_product">Product</label>
      <select id="o_product" name="product_id" required>
        @foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->product_name }} — ₱{{ number_format($p->unit_price, 2) }}</option>@endforeach
      </select></div>
    <div><label for="o_qty">Quantity</label><input id="o_qty" type="number" name="quantity" min="1" max="500" value="{{ old('quantity', 1) }}" required></div>
    <div><label for="o_addr">Delivery address</label><input id="o_addr" name="delivery_address" maxlength="255" value="{{ old('delivery_address', $customer->address) }}" required></div>
    <div><label for="o_date">Delivery date</label><input id="o_date" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date', today()->toDateString()) }}" required></div>
    <div><label for="o_rem">Note <small>(optional)</small></label><input id="o_rem" name="remarks" maxlength="255" value="{{ old('remarks') }}"></div>
    <div style="align-self:end"><button>Review order</button></div>
  </form>
  @endif
</div>

<div class="card">
  <h3 style="margin-top:0">Your orders</h3>
  <table><tr><th>#</th><th>Order</th><th>When</th><th>Total</th><th>Status</th></tr>
  @forelse($orders as $o)
    <tr><td>{{ $o->id }}</td>
      <td>{{ $o->quantity }} × {{ $o->product->product_name }}<br><small>{{ $o->delivery_address }}</small></td>
      <td>{{ $o->preferred_date->format('M j') }}</td>
      <td>₱{{ number_format($o->total(), 2) }}</td>
      <td><span class="badge {{ $o->status === 'Delivered' ? 'good' : (in_array($o->status, ['Rejected', 'Cancelled']) ? 'warn' : '') }}">{{ $o->status }}</span>
        @if($o->status === 'Rejected' && $o->decision_note)<br><small>Reason: {{ $o->decision_note }}</small>@endif</td></tr>
  @empty<tr><td colspan="5" class="empty">You have not placed an order yet.</td></tr>@endforelse</table>
</div>
@endsection
