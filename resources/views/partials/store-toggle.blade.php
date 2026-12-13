{{-- Owner/Staff: one click sets the store Open or Closed. The newest status is what customers see. --}}
@php $open = \App\Models\StoreStatus::isOpen(); @endphp
<form method="post" action="{{ route('store.status') }}">@csrf
  <input type="hidden" name="status" value="{{ $open ? 'Closed' : 'Open' }}">
  <button class="alt sm store-toggle {{ $open ? 'is-open' : 'is-closed' }}" title="Click to set the store {{ $open ? 'Closed' : 'Open' }}">{{ $open ? '● Store OPEN' : '● Store CLOSED' }}</button>
</form>
