<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeadImportService
{
    public const MAX_ROWS = 1000;

    /**
     * Canonical Lead fields mapped from flexible CSV header aliases.
     */
    private const HEADER_ALIASES = [
        'contact_name' => ['contact_name', 'contact name', 'name', 'full name', 'customer name', 'lead name', 'contact person'],
        'phone' => ['phone', 'mobile', 'mobile number', 'phone number', 'contact number', 'contact no', 'mobile no', 'tel'],
        'company_name' => ['company_name', 'company name', 'company', 'organization', 'organisation', 'business name', 'firm name'],
        'email' => ['email', 'email address', 'e-mail', 'mail'],
        'whatsapp_number' => ['whatsapp_number', 'whatsapp', 'whatsapp number', 'whatsapp no'],
        'alternate_phone' => ['alternate_phone', 'alternate phone', 'alt phone', 'secondary phone', 'secondary mobile'],
        'designation' => ['designation', 'role', 'job title', 'title', 'position'],
        'city' => ['city', 'location', 'town'],
        'state_code' => ['state_code', 'state code'],
        'pincode' => ['pincode', 'pin code', 'pin', 'zip', 'postal code'],
        'gst_number' => ['gst_number', 'gstin', 'gst', 'gst number', 'gst no'],
        'address' => ['address', 'street address', 'full address'],
        'industry' => ['industry', 'sector', 'business type'],
        'product_category_inquiry' => ['product_category_inquiry', 'product category', 'product', 'category', 'interest', 'product interest'],
        'moq' => ['moq', 'quantity', 'qty', 'order quantity', 'units'],
        'estimated_value' => ['estimated_value', 'estimated value', 'budget', 'deal value', 'value', 'amount'],
        'lead_priority' => ['lead_priority', 'priority', 'urgency'],
        'requirement_description' => ['requirement_description', 'requirement', 'requirements', 'notes', 'note', 'description', 'remarks'],
    ];

    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Generate a UTF-8 BOM CSV template ready for Excel / Google Sheets.
     */
    public function generateTemplateCsv(): string
    {
        $headers = [
            'contact_name',
            'phone',
            'company_name',
            'email',
            'whatsapp_number',
            'designation',
            'city',
            'pincode',
            'gst_number',
            'industry',
            'product_category_inquiry',
            'moq',
            'estimated_value',
            'lead_priority',
            'requirement_description',
        ];

        $sampleRows = [
            [
                'Rahul Deshmukh',
                '9822012345',
                'Apex Tech Solutions Pvt Ltd',
                'rahul@apextech.in',
                '9822012345',
                'HR Manager',
                'Pune',
                '411001',
                '27AABCA1234F1Z5',
                'Corporate Office',
                'Corporate T-Shirts',
                '250',
                '125000',
                'hot',
                '250 Polo T-Shirts with left-chest logo embroidery',
            ],
            [
                'Sneha Kulkarni',
                '9765098765',
                'Sahyadri Public School',
                'sneha@sahyadrischool.edu.in',
                '',
                'Principal',
                'Nashik',
                '422005',
                '',
                'School',
                'Uniforms',
                '500',
                '225000',
                'warm',
                'Annual student sports t-shirts and caps requirement',
            ],
        ];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        foreach ($sampleRows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv ?: '';
    }

    /**
     * Dry-run preview of uploaded CSV: validates rows and flags in-DB / in-file duplicates.
     */
    public function preview(UploadedFile $file, int $companyId): array
    {
        $parsed = $this->parseCsv($file);
        $existingLookup = $this->buildExistingLookup($companyId);

        $seenPhones = [];
        $seenEmails = [];
        $rows = [];
        $summary = [
            'total' => 0,
            'ready' => 0,
            'duplicates' => 0,
            'errors' => 0,
        ];

        foreach ($parsed['rows'] as $entry) {
            $summary['total']++;
            $evaluated = $this->evaluateRow(
                $entry['row_number'],
                $entry['data'],
                $existingLookup,
                $seenPhones,
                $seenEmails
            );

            if ($evaluated['status'] === 'error') {
                $summary['errors']++;
            } elseif ($evaluated['status'] === 'duplicate') {
                $summary['duplicates']++;
            } else {
                $summary['ready']++;
            }

            $rows[] = $evaluated;
        }

        return [
            'summary' => $summary,
            'detected_columns' => $parsed['columns'],
            'rows' => $rows,
        ];
    }

    /**
     * Execute bulk lead import inside a database transaction.
     */
    public function import(
        UploadedFile $file,
        int $companyId,
        int $sourceId,
        int $statusId,
        string $duplicateAction = 'skip'
    ): array {
        $parsed = $this->parseCsv($file);
        $existingLookup = $this->buildExistingLookup($companyId);

        $seenPhones = [];
        $seenEmails = [];
        $result = [
            'total' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        DB::transaction(function () use (
            $parsed,
            $companyId,
            $sourceId,
            $statusId,
            $duplicateAction,
            &$existingLookup,
            &$seenPhones,
            &$seenEmails,
            &$result
        ) {
            foreach ($parsed['rows'] as $entry) {
                $result['total']++;
                $evaluated = $this->evaluateRow(
                    $entry['row_number'],
                    $entry['data'],
                    $existingLookup,
                    $seenPhones,
                    $seenEmails
                );

                if ($evaluated['status'] === 'error') {
                    $result['failed']++;
                    if (count($result['errors']) < 50) {
                        $result['errors'][] = [
                            'row_number' => $entry['row_number'],
                            'reason' => $evaluated['message'],
                        ];
                    }
                    continue;
                }

                $payload = $evaluated['normalized'];

                if ($evaluated['status'] === 'duplicate') {
                    if ($duplicateAction === 'skip') {
                        $result['skipped']++;
                        continue;
                    }

                    if ($duplicateAction === 'update') {
                        $matchedId = $evaluated['matched_lead_id'];
                        if (empty($matchedId)) {
                            $normPhone = $this->normalizePhone((string) ($payload['phone'] ?? ''));
                            $normEmail = strtolower(trim((string) ($payload['email'] ?? '')));
                            $matched = $existingLookup['phones'][$normPhone]
                                ?? ($normEmail !== '' ? ($existingLookup['emails'][$normEmail] ?? null) : null);
                            $matchedId = $matched['id'] ?? null;
                        }

                        if (! empty($matchedId)) {
                            $existingLead = Lead::where('company_id', $companyId)
                                ->where('id', $matchedId)
                                ->first();

                            if ($existingLead) {
                                $updates = $this->buildNonEmptyUpdatePayload($payload);
                                if (! empty($updates)) {
                                    $existingLead->update($updates);
                                    LeadActivity::create([
                                        'company_id' => $companyId,
                                        'lead_id' => $existingLead->id,
                                        'user_id' => Auth::id() ?? $existingLead->owner_id,
                                        'action_by_name' => Auth::user()?->name ?? 'System',
                                        'activity_type' => 'lead_updated',
                                        'description' => "Lead updated via CSV import ({$existingLead->lead_code})",
                                    ]);
                                }
                                $result['updated']++;
                                continue;
                            }
                        }
                    }
                }

                $lead = $this->leadService->createLead(array_merge($payload, [
                    'company_id' => $companyId,
                    'source_id' => $sourceId,
                    'status_id' => $statusId,
                    'owner_id' => Auth::id(),
                ]));

                $this->registerLeadInLookup($lead, $existingLookup);
                $result['imported']++;
            }
        });

        return $result;
    }

    /**
     * Parse CSV file into canonical mapped rows.
     */
    private function parseCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            throw new RuntimeException('Uploaded CSV file could not be read.');
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to open uploaded CSV file.');
        }

        $rawHeaders = fgetcsv($handle);
        if ($rawHeaders === false || empty($rawHeaders)) {
            fclose($handle);
            throw new RuntimeException('The CSV file is empty or missing a header row.');
        }

        // Strip UTF-8 BOM from first header cell if present
        $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeaders[0]);

        $columnMap = [];
        foreach ($rawHeaders as $index => $header) {
            $canonical = $this->mapHeaderToCanonical((string) $header);
            if ($canonical !== null && ! in_array($canonical, $columnMap, true)) {
                $columnMap[$index] = $canonical;
            }
        }

        if (! in_array('contact_name', $columnMap, true) || ! in_array('phone', $columnMap, true)) {
            fclose($handle);
            throw new RuntimeException('CSV must include "contact_name" (or Name) and "phone" (or Mobile) columns.');
        }

        $rows = [];
        $rowNumber = 1;

        while (($rawRow = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip completely blank lines
            $nonEmpty = array_filter($rawRow, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                throw new RuntimeException('CSV exceeds maximum limit of ' . self::MAX_ROWS . ' rows per import.');
            }

            $mapped = [];
            foreach ($columnMap as $colIdx => $field) {
                $mapped[$field] = isset($rawRow[$colIdx]) ? trim((string) $rawRow[$colIdx]) : '';
            }

            $rows[] = [
                'row_number' => $rowNumber,
                'data' => $mapped,
            ];
        }

        fclose($handle);

        if (empty($rows)) {
            throw new RuntimeException('No data rows found in the uploaded CSV file.');
        }

        return [
            'columns' => array_values($columnMap),
            'rows' => $rows,
        ];
    }

    private function mapHeaderToCanonical(string $header): ?string
    {
        $normalized = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', ' ', $header)));

        foreach (self::HEADER_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $normalizedAlias = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', ' ', $alias)));
                if ($normalized === $normalizedAlias) {
                    return $canonical;
                }
            }
        }

        return null;
    }

    private function buildExistingLookup(int $companyId): array
    {
        $lookup = [
            'phones' => [],
            'emails' => [],
        ];

        Lead::where('company_id', $companyId)
            ->select('id', 'lead_code', 'contact_name', 'phone', 'email')
            ->chunkById(500, function ($leads) use (&$lookup) {
                foreach ($leads as $lead) {
                    $this->registerLeadInLookup($lead, $lookup);
                }
            });

        return $lookup;
    }

    private function registerLeadInLookup(Lead $lead, array &$lookup): void
    {
        $normPhone = $this->normalizePhone((string) $lead->phone);
        if ($normPhone !== '' && ! isset($lookup['phones'][$normPhone])) {
            $lookup['phones'][$normPhone] = [
                'id' => $lead->id,
                'lead_code' => $lead->lead_code,
                'contact_name' => $lead->contact_name,
            ];
        }

        $normEmail = strtolower(trim((string) $lead->email));
        if ($normEmail !== '' && ! isset($lookup['emails'][$normEmail])) {
            $lookup['emails'][$normEmail] = [
                'id' => $lead->id,
                'lead_code' => $lead->lead_code,
                'contact_name' => $lead->contact_name,
            ];
        }
    }

    private function evaluateRow(
        int $rowNumber,
        array $data,
        array $existingLookup,
        array &$seenPhones,
        array &$seenEmails
    ): array {
        $contactName = trim((string) ($data['contact_name'] ?? ''));
        $phoneRaw = trim((string) ($data['phone'] ?? ''));
        $emailRaw = strtolower(trim((string) ($data['email'] ?? '')));
        $companyName = trim((string) ($data['company_name'] ?? ''));

        $errors = [];
        if ($contactName === '') {
            $errors[] = 'Contact name is required';
        }
        if ($phoneRaw === '') {
            $errors[] = 'Phone number is required';
        } elseif (strlen($this->normalizePhone($phoneRaw)) < 7) {
            $errors[] = 'Phone number looks invalid (too short)';
        }
        if ($emailRaw !== '' && ! filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }

        $moq = null;
        if (($data['moq'] ?? '') !== '') {
            if (! is_numeric($data['moq']) || (int) $data['moq'] < 1) {
                $errors[] = 'MOQ must be a positive number';
            } else {
                $moq = (int) $data['moq'];
            }
        }

        $estimatedValue = 0.0;
        if (($data['estimated_value'] ?? '') !== '') {
            $cleanAmount = str_replace([',', '₹', ' '], '', (string) $data['estimated_value']);
            if (! is_numeric($cleanAmount) || (float) $cleanAmount < 0) {
                $errors[] = 'Estimated value must be a valid non-negative number';
            } else {
                $estimatedValue = round((float) $cleanAmount, 2);
            }
        }

        $priorityRaw = strtolower(trim((string) ($data['lead_priority'] ?? 'warm')));
        if ($priorityRaw === '') {
            $priorityRaw = 'warm';
        }
        if (! in_array($priorityRaw, ['hot', 'warm', 'cold'], true)) {
            $priorityRaw = 'warm';
        }

        if (! empty($errors)) {
            return [
                'row_number' => $rowNumber,
                'status' => 'error',
                'message' => implode('; ', $errors),
                'contact_name' => $contactName,
                'phone' => $phoneRaw,
                'company_name' => $companyName,
                'email' => $emailRaw,
                'matched_lead_id' => null,
                'normalized' => [],
            ];
        }

        $normPhone = $this->normalizePhone($phoneRaw);
        $matchedLead = $existingLookup['phones'][$normPhone]
            ?? ($emailRaw !== '' ? ($existingLookup['emails'][$emailRaw] ?? null) : null);

        $status = 'ready';
        $message = 'Ready to import';
        $matchedLeadId = null;

        if ($matchedLead) {
            $status = 'duplicate';
            $matchedLeadId = $matchedLead['id'];
            $message = "Matches existing lead {$matchedLead['lead_code']} ({$matchedLead['contact_name']})";
        } elseif (isset($seenPhones[$normPhone]) || ($emailRaw !== '' && isset($seenEmails[$emailRaw]))) {
            $firstRow = $seenPhones[$normPhone] ?? $seenEmails[$emailRaw];
            $status = 'duplicate';
            $message = "Duplicate within CSV (already on row {$firstRow})";
        }

        if ($normPhone !== '' && ! isset($seenPhones[$normPhone])) {
            $seenPhones[$normPhone] = $rowNumber;
        }
        if ($emailRaw !== '' && ! isset($seenEmails[$emailRaw])) {
            $seenEmails[$emailRaw] = $rowNumber;
        }

        $normalized = array_filter([
            'contact_name' => mb_substr($contactName, 0, 191),
            'phone' => mb_substr($phoneRaw, 0, 32),
            'company_name' => $companyName !== '' ? mb_substr($companyName, 0, 191) : null,
            'email' => $emailRaw !== '' ? mb_substr($emailRaw, 0, 191) : null,
            'whatsapp_number' => ($data['whatsapp_number'] ?? '') !== '' ? mb_substr($data['whatsapp_number'], 0, 32) : mb_substr($phoneRaw, 0, 32),
            'alternate_phone' => ($data['alternate_phone'] ?? '') !== '' ? mb_substr($data['alternate_phone'], 0, 32) : null,
            'designation' => ($data['designation'] ?? '') !== '' ? mb_substr($data['designation'], 0, 128) : null,
            'city' => ($data['city'] ?? '') !== '' ? mb_substr($data['city'], 0, 100) : null,
            'state_code' => ($data['state_code'] ?? '') !== '' ? strtoupper(mb_substr($data['state_code'], 0, 2)) : null,
            'pincode' => ($data['pincode'] ?? '') !== '' ? mb_substr($data['pincode'], 0, 10) : null,
            'gst_number' => ($data['gst_number'] ?? '') !== '' ? strtoupper(mb_substr($data['gst_number'], 0, 15)) : null,
            'address' => ($data['address'] ?? '') !== '' ? mb_substr($data['address'], 0, 1000) : null,
            'industry' => ($data['industry'] ?? '') !== '' ? mb_substr($data['industry'], 0, 64) : null,
            'product_category_inquiry' => ($data['product_category_inquiry'] ?? '') !== '' ? mb_substr($data['product_category_inquiry'], 0, 128) : null,
            'moq' => $moq,
            'estimated_value' => $estimatedValue,
            'lead_priority' => $priorityRaw,
            'requirement_description' => ($data['requirement_description'] ?? '') !== '' ? mb_substr($data['requirement_description'], 0, 3000) : null,
        ], fn ($v) => $v !== null);

        return [
            'row_number' => $rowNumber,
            'status' => $status,
            'message' => $message,
            'contact_name' => $contactName,
            'phone' => $phoneRaw,
            'company_name' => $companyName,
            'email' => $emailRaw,
            'matched_lead_id' => $matchedLeadId,
            'normalized' => $normalized,
        ];
    }

    private function buildNonEmptyUpdatePayload(array $payload): array
    {
        $updatableFields = [
            'company_name',
            'email',
            'whatsapp_number',
            'alternate_phone',
            'designation',
            'city',
            'state_code',
            'pincode',
            'gst_number',
            'address',
            'industry',
            'product_category_inquiry',
            'moq',
            'requirement_description',
        ];

        $updates = [];
        foreach ($updatableFields as $field) {
            if (! empty($payload[$field])) {
                $updates[$field] = $payload[$field];
            }
        }
        if (! empty($payload['estimated_value']) && $payload['estimated_value'] > 0) {
            $updates['estimated_value'] = $payload['estimated_value'];
        }

        return $updates;
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            return substr($digits, -10);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }
}
