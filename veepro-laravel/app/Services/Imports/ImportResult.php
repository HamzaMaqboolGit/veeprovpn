<?php

namespace App\Services\Imports;

/** Immutable result shape shared by API responses, history and UI summaries. */
final class ImportResult
{
    public function __construct(
        public readonly int $total,
        public readonly int $successful,
        public readonly int $updated,
        public readonly int $skipped,
        public readonly int $failed,
        public readonly array $errors = [],
    ) {}

    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'successful' => $this->successful,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'failed' => $this->failed,
            'errors' => $this->errors,
        ];
    }
}
