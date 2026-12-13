<?php

namespace App\Http\Controllers;

use App\Models\StoreStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreStatusController extends Controller
{
    public function update(Request $request)
    {
        $status = $request->validate([
            'status' => ['required', Rule::in(['Open', 'Closed'])],
        ], ['status.*' => 'Choose Open or Closed.'])['status'];

        StoreStatus::set($status, $request->user());

        return back()->with('ok', "Store is now {$status}.");
    }
}
