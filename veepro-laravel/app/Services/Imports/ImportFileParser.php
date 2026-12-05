<?php

namespace App\Services\Imports;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class ImportFileParser
{
    public const MAX_BYTES = 10485760;
    public const MAX_ROWS = 5000;

    public function parse(UploadedFile $file): array
    {
        abort_if($file->getSize() > self::MAX_BYTES, 422, 'Files must be 10 MB or smaller.');
        $extension = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($extension, ['csv', 'xlsx', 'xls'], true), 422, 'Only CSV, XLSX and XLS files are supported.');

        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $raw = $reader->load($file->getRealPath())->getActiveSheet()->toArray(null, true, true, true);
        $headerRow = array_shift($raw) ?: [];
        $headers = [];
        foreach ($headerRow as $header) {
            $normalised = $this->normaliseHeader((string) $header);
            if ($normalised !== '') $headers[] = $normalised;
        }
        abort_if($headers === [], 422, 'The spreadsheet must contain a header row.');

        $rows = [];
        foreach ($raw as $line) {
            $row = [];
            $empty = true;
            foreach ($headers as $index => $header) {
                $value = $line[array_keys($line)[$index] ?? ''] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                if ($value !== null && $value !== '') $empty = false;
                $row[$header] = $value;
            }
            if (!$empty) $rows[] = $row;
        }
        abort_if(count($rows) > self::MAX_ROWS, 422, 'A maximum of 5,000 records can be imported at once.');

        return ['headers' => $headers, 'rows' => $rows];
    }

    public function normaliseHeader(string $header): string
    {
        return strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '_', trim($header)), '_'));
    }
}
