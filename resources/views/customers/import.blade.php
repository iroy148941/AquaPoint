@extends('layouts.app')
@section('title', 'Import customers')
@section('content')
<div class="card">
  <div class="toolbar"><h2>Import customers</h2><a class="btn alt" href="{{ route('customers.index') }}">Back to customers</a></div>
  <p><small>Upload a CSV file with this header row: <code>customer_name,contact_number,address,customer_type</code>.
    Customer type must be Household, Sari-sari Store, Office or Other. Good rows are saved; bad rows are listed below with the reason.</small></p>
  <form method="post" action="{{ route('customers.import.store') }}" enctype="multipart/form-data" class="inline">@csrf
    <input type="file" name="file" accept=".csv,text/csv" aria-label="CSV file" required>
    <button>Import</button>
  </form>
</div>

@if($result)
<div class="card">
  <h3 style="margin-top:0">Import result</h3>
  @if($result['fatal'])<div class="flash err" role="alert">{{ $result['fatal'] }}</div>@endif
  <p><span class="badge good">{{ $result['imported'] }} imported</span> <span class="badge {{ count($result['rejected']) ? 'warn' : '' }}">{{ count($result['rejected']) }} rejected</span></p>
  @if($result['rejected'])
  <table><tr><th>Line</th><th>Row</th><th>Why it was rejected</th></tr>
    @foreach($result['rejected'] as $r)<tr><td>{{ $r['line'] }}</td><td><small>{{ $r['data'] }}</small></td><td>{{ $r['reason'] }}</td></tr>@endforeach
  </table>
  @endif
</div>
@endif
@endsection
