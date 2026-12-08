<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Tricycle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;     
use Illuminate\Support\Facades\Validator;   
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportController extends Controller
{
    /**
     * Read and validate a CSV file without saving any records.
     */
    public function preview(Request $request)
    {
        $validated = $request->validate([
            'import_type' => ['required', Rule::in(['drivers', 'tricycles'])],
            'file' => ['required', 'file', 'max:1024'],
        ]);

        $type = $validated['import_type'];

        $file = $request->file('file');

        if (strtolower($file->getClientOriginalExtension()) !== 'csv') {
            return response()->json([
                'message' => 'Please upload a file with a .csv extension.',
            ], 422);
        }

        $content = file_get_contents($file->getRealPath());

        if ($content === false || !mb_check_encoding($content, 'UTF-8')) {
            return response()->json([
                'message' => 'The CSV file must use UTF-8 encoding.',
            ], 422);
        }

        $handle = fopen($file->getRealPath(), 'r');

        if (!$handle) {
            return response()->json([
                'message' => 'The CSV file could not be opened.',
            ], 422);
        }

        try {
            $headers = fgetcsv($handle);

            if (!$headers || count($headers) === 0) {
                return response()->json([
                    'message' => 'The CSV file is empty or has no header row.',
                ], 422);
            }

            $headers = array_map(function ($header) {
                $header = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);

                return strtolower(trim($header));
            }, $headers);

            if (count($headers) !== count(array_unique($headers))) {
                return response()->json([
                    'message' => 'The CSV file contains duplicate column names.',
                ], 422);
            }

            $requiredHeaders = $validated['import_type'] === 'drivers'
                ? ['name', 'username', 'email', 'contact', 'type']
                : ['unit_number', 'plate_number', 'model', 'daily_rate'];

            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                return response()->json([
                    'message' => 'Your CSV file is missing required columns: '
                        . implode(', ', $missingHeaders),
                ], 422);
            }

            $rows = [];
            $seen = [
                'username' => [],
                'email' => [],
                'unit_number' => [],
                'plate_number' => [],
            ];

            $rowNumber = 1;

            while (($values = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Ignore completely blank rows.
                if (
                    count($values) === 1 &&
                    trim((string) $values[0]) === ''
                ) {
                    continue;
                }

                if (count($rows) >= 1000) {
                    return response()->json([
                        'message' => 'A maximum of 1,000 records can be imported at once.',
                    ], 422);
                }

                if (count($values) !== count($headers)) {
                    $rows[] = [
                        'row_number' => $rowNumber,
                        'data' => [],
                        'valid' => false,
                        'reason' => 'The number of values does not match the CSV columns.',
                    ];

                    continue;
                }

                $data = array_combine(
                    $headers,
                    array_map(
                        fn ($value) => trim((string) $value),
                        $values
                    )
                );

                $errors = $this->validateRow(
                    $validated['import_type'],
                    $data,
                    $seen
                );

                $valid = empty($errors);

                $rows[] = [
                    'row_number' => $rowNumber,
                    'data' => $data,
                    'valid' => $valid,
                    'reason' => $valid ? 'Ready to import.' : implode(' ', $errors),
                ];
            }

            if (empty($rows)) {
                return response()->json([
                    'message' => 'The CSV file does not contain any records.',
                ], 422);
            }

            $token = Str::random(64);

            Cache::put(
                'csv-import:' . $token,
                [
                    'type' => $validated['import_type'],
                    'rows' => $rows,
                ],
                now()->addMinutes(15)
            );

            $validCount = collect($rows)->where('valid', true)->count();

            return response()->json([
                'message' => 'CSV preview completed.',
                'token' => $token,
                'rows' => $rows,
                'total' => count($rows),
                'valid' => $validCount,
                'invalid' => count($rows) - $validCount,
            ]);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Validate an individual CSV row and check for duplicates.
     */
    private function validateRow(
        string $type,
        array &$data,
        array &$seen
    ): array {
        if ($type === 'drivers') {
            $data['type'] = strtolower(trim($data['type'] ?? ''));

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'contact' => ['required', 'string', 'max:30'],
                'type' => ['required', Rule::in(['regular', 'substitute'])],
            ]);

            if ($validator->fails()) {
                return $validator->errors()->all();
            }

            $errors = [];
            $username = strtolower($data['username']);
            $email = strtolower($data['email']);

            if (User::whereRaw('LOWER(username) = ?', [$username])->exists()) {
                $errors[] = 'Username already exists.';
            }

            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $errors[] = 'Email address already exists.';
            }

            if (isset($seen['username'][$username])) {
                $errors[] = 'Username is duplicated in this CSV file.';
            }

            if (isset($seen['email'][$email])) {
                $errors[] = 'Email address is duplicated in this CSV file.';
            }

            if (!empty($errors)) {
                return $errors;
            }

            $seen['username'][$username] = true;
            $seen['email'][$email] = true;

            return [];
        }

        $validator = Validator::make($data, [
            'unit_number' => ['required', 'string', 'max:50'],
            'plate_number' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:100'],
            'daily_rate' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999999.99',
            ],
        ]);

        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        $unitNumber = strtolower($data['unit_number']);
        $plateNumber = strtolower($data['plate_number']);

        $errors = [];

        if (
            Tricycle::whereRaw('LOWER(unit_number) = ?', [$unitNumber])
                ->exists()
        ) {
            $errors[] = 'Unit number already exists.';
        }

        if (
            Tricycle::whereRaw('LOWER(plate_number) = ?', [$plateNumber])
                ->exists()
        ) {
            $errors[] = 'Plate number already exists.';
        }

        if (isset($seen['unit_number'][$unitNumber])) {
            $errors[] = 'Unit number is duplicated in this CSV file.';
        }

        if (isset($seen['plate_number'][$plateNumber])) {
            $errors[] = 'Plate number is duplicated in this CSV file.';
        }

        if (!empty($errors)) {
            return $errors;
        }

        $seen['unit_number'][$unitNumber] = true;
        $seen['plate_number'][$plateNumber] = true;

        return [];
    }

    /**
     * Save only the valid rows from a previously reviewed preview.
     */
    public function confirm(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);

        $cacheKey = 'csv-import:' . $validated['token'];
        $import = Cache::get($cacheKey);

        if (!$import) {
            return response()->json([
                'message' => 'Your preview has expired. Please upload the CSV file again.',
            ], 422);
        }

        $validRows = collect($import['rows'])
            ->where('valid', true)
            ->values();

        if ($validRows->isEmpty()) {
            return response()->json([
                'message' => 'There are no valid records to import.',
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($import, $validRows) {
                $imported = 0;
                $temporaryPasswords = [];

                foreach ($validRows as $row) {
                    $data = $row['data'];

                    if ($import['type'] === 'drivers') {
                        // Check again in case a record was added after preview.
                        if (
                            User::where('username', $data['username'])->exists() ||
                            User::where('email', $data['email'])->exists()
                        ) {
                            throw ValidationException::withMessages([
                                'import' => 'A username or email address from the preview now exists. Please upload and preview the file again.',
                            ]);
                        }

                        $temporaryPassword = Str::random(16);

                        $user = User::create([
                            'name' => $data['name'],
                            'username' => $data['username'],
                            'email' => $data['email'],
                            'password' => Hash::make($temporaryPassword),
                            'role' => 'driver',
                            'is_active' => true,
                        ]);

                        Driver::create([
                            'user_id' => $user->id,
                            'contact_number' => $data['contact'],
                            'driver_type' => $data['type'],
                        ]);

                        $temporaryPasswords[] = [
                            'name' => $data['name'],
                            'username' => $data['username'],
                            'temporary_password' => $temporaryPassword,
                        ];
                    } else {
                        if (
                            Tricycle::where('unit_number', $data['unit_number'])->exists() ||
                            Tricycle::where('plate_number', $data['plate_number'])->exists()
                        ) {
                            throw ValidationException::withMessages([
                                'import' => 'A unit number or plate number from the preview now exists. Please upload and preview the file again.',
                            ]);
                        }

                        Tricycle::create([
                            'unit_number' => $data['unit_number'],
                            'plate_number' => $data['plate_number'],
                            'model' => $data['model'],
                            'daily_rate' => $data['daily_rate'],
                            'status' => 'available',
                        ]);
                    }

                    $imported++;
                }

                return [
                    'imported' => $imported,
                    'temporary_passwords' => $temporaryPasswords,
                ];
            });

            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Import completed successfully.',
                'imported' => $result['imported'],
                'temporary_passwords' => $result['temporary_passwords'],
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'The import could not be completed. No records were saved. Please check your database and try again.',
            ], 500);
        }
    }

    /**
     * Download a sample CSV template.
     */
    public function template(string $type)
    {
        if (!in_array($type, ['drivers', 'tricycles'], true)) {
            abort(404);
        }

        $headers = $type === 'drivers'
            ? ['name', 'username', 'email', 'contact', 'type']
            : ['unit_number', 'plate_number', 'model', 'daily_rate'];

        $filename = $type . '-import-template.csv';

        return response()->streamDownload(function () use ($headers) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM helps spreadsheet programs recognize the encoding.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, $headers);

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
