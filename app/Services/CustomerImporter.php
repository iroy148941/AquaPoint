<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Imports the client's existing customer list from a CSV file.
 * Good rows are saved; every bad row is reported with its line number and reason. Nothing is skipped silently.
 */
class CustomerImporter
{
    public const COLUMNS = ['customer_name', 'contact_number', 'address', 'customer_type'];
    public const MAX_ROWS = 1000;

    /** @return array{imported:int, rejected:array<int, array{line:int, reason:string, data:string}>, fatal:?string} */
    public function import(string $path): array
    {
        $result = ['imported' => 0, 'rejected' => [], 'fatal' => null];

        $handle = @fopen($path, 'r');
        if (! $handle) {
            return $result + ['fatal' => 'The file could not be read.'];
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        if ($header === false || $header === [null]) {
            fclose($handle);

            return ['imported' => 0, 'rejected' => [], 'fatal' => 'The file is empty.'];
        }
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);

        $missing = array_diff(self::COLUMNS, $header);
        if ($missing) {
            fclose($handle);

            return ['imported' => 0, 'rejected' => [], 'fatal' => 'Missing column(s): '.implode(', ', $missing).'. Expected header: '.implode(',', self::COLUMNS).'.'];
        }

        // Numbers already in the database, so a re-uploaded file does not create duplicates.
        $known = Customer::whereNotNull('contact_number')->pluck('customer_name', 'contact_number')
            ->mapWithKeys(fn ($name, $number) => [$this->digits($number) => $name])->all();

        $line = 1;
        $rows = 0;
        DB::transaction(function () use ($handle, $header, &$known, &$line, &$rows, &$result) {
            while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if ($cells === [null]) {
                    continue; // truly blank line, not a record
                }
                if (++$rows > self::MAX_ROWS) {
                    $result['fatal'] = 'Only the first '.self::MAX_ROWS.' rows were read. Split the file and upload the rest.';
                    break;
                }

                $raw = implode(', ', array_map('trim', $cells));
                if (count($cells) !== count($header)) {
                    $result['rejected'][] = ['line' => $line, 'reason' => 'Wrong number of columns (found '.count($cells).', expected '.count($header).').', 'data' => $raw];
                    continue;
                }

                $row = array_map(fn ($v) => trim((string) $v), array_combine($header, $cells));
                $row = array_intersect_key($row, array_flip(self::COLUMNS));

                $validator = Validator::make($row, [
                    'customer_name'  => ['required', 'string', 'min:2', 'max:100'],
                    'contact_number' => ['required', 'regex:/^[0-9+\-\s()]{7,15}$/'],
                    'address'        => ['required', 'string', 'max:255'],
                    'customer_type'  => ['required', Rule::in(Customer::TYPES)],
                ], [
                    'customer_name.required'  => 'Customer name is blank.',
                    'customer_name.min'       => 'Customer name is too short.',
                    'contact_number.required' => 'Contact number is blank.',
                    'contact_number.regex'    => 'Contact number is not valid (7 to 15 digits).',
                    'address.required'        => 'Address is blank.',
                    'customer_type.required'  => 'Customer type is blank.',
                    'customer_type.in'        => 'Customer type must be one of: '.implode(', ', Customer::TYPES).'.',
                ]);

                if ($validator->fails()) {
                    $result['rejected'][] = ['line' => $line, 'reason' => implode(' ', $validator->errors()->all()), 'data' => $raw];
                    continue;
                }

                $key = $this->digits($row['contact_number']);
                if (isset($known[$key])) {
                    $result['rejected'][] = ['line' => $line, 'reason' => "Duplicate: contact number already belongs to {$known[$key]}.", 'data' => $raw];
                    continue;
                }

                Customer::create($row);
                $known[$key] = $row['customer_name'];
                $result['imported']++;
            }
        });
        fclose($handle);

        return $result;
    }

    private function digits(string $number): string
    {
        return preg_replace('/\D/', '', $number);
    }
}
