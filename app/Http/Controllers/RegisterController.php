<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function show() { return view('auth.register'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'      => ['required', 'string', 'min:2', 'max:100'],
            'username'       => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password'       => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'contact_number' => ['required', 'regex:/^[0-9+\-\s()]{7,15}$/'],
            'address'        => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'full_name.required'      => 'Enter your full name.',
            'username.regex'          => 'Username may only use letters, numbers, dots, dashes and underscores.',
            'username.unique'         => 'That username is already taken.',
            'username.min'            => 'Username must be at least 4 characters.',
            'password.min'            => 'Password must be at least 8 characters.',
            'password.confirmed'      => 'The two passwords do not match.',
            'contact_number.required' => 'Enter your contact number.',
            'contact_number.regex'    => 'Enter a valid contact number (7 to 15 digits; + - ( ) and spaces allowed).',
            'address.required'        => 'Enter your delivery address.',
            'address.min'             => 'The address is too short.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'full_name' => $data['full_name'], 'username' => $data['username'],
                'password' => $data['password'], 'role' => 'customer',
            ]);
            Customer::create([
                'user_id' => $user->id, 'customer_name' => $data['full_name'],
                'contact_number' => $data['contact_number'], 'address' => $data['address'], 'customer_type' => 'Household',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.order')->with('ok', 'Welcome! Your account is ready.');
    }
}
