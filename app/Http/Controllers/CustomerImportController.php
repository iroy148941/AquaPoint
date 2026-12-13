<?php

namespace App\Http\Controllers;

use App\Services\CustomerImporter;
use Illuminate\Http\Request;

class CustomerImportController extends Controller
{
    public function show()
    {
        return view('customers.import', ['result' => null]);
    }

    public function store(Request $request, CustomerImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt', 'max:2048'],
        ], [
            'file.required'   => 'Choose a CSV file to upload.',
            'file.extensions' => 'The file must be a .csv file.',
            'file.max'        => 'The file is too large (2 MB maximum).',
            'file.*'          => 'The upload failed. Please try again.',
        ]);

        return view('customers.import', ['result' => $importer->import($request->file('file')->getRealPath())]);
    }
}
