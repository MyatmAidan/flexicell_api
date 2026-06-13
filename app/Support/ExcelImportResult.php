<?php

namespace App\Support;

final class ExcelImportResult
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function addError(int $row, string $message): void
    {
        $this->errors[] = "Row {$row}: {$message}";
    }

    public function toArray(): array
    {
        return [
            'status'  => empty($this->errors) || ($this->created + $this->updated) > 0,
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'errors'  => $this->errors,
            'message' => $this->buildMessage(),
        ];
    }

    private function buildMessage(): string
    {
        $parts = [];
        if ($this->created > 0) {
            $parts[] = "{$this->created} created";
        }
        if ($this->updated > 0) {
            $parts[] = "{$this->updated} updated";
        }
        if ($this->skipped > 0) {
            $parts[] = "{$this->skipped} skipped";
        }
        if (count($this->errors) > 0) {
            $parts[] = count($this->errors) . ' error(s)';
        }

        return $parts ? implode(', ', $parts) . '.' : 'No rows processed.';
    }
}
