<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan .xlsx sederhana. Semua teks yang diawali karakter formula (= + - @ tab CR) diberi
 * tanda kutip di depan supaya tidak dijalankan Excel (formula injection, docs 08 C13).
 */
final class SpreadsheetExport
{
    /** @param  iterable<array<int, mixed>>  $rows */
    public static function download(string $filename, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(self::safe(...), $row)));
            }
            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Bagian nama file yang aman (huruf besar dipertahankan, mis. "4A"); "/" dsb. jadi "-". */
    public static function filenamePart(string $value): string
    {
        return trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), '-') ?: 'data';
    }

    public static function safe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
