<?php

namespace App\Services;

use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class SpreadsheetReader
{
    /**
     * Membaca baris spreadsheet (XLSX atau CSV) menjadi array asosiatif ter-normalisasi
     * berdasarkan baris header pertama yang tidak kosong.
     *
     * @return array<int, array{row_number: int, data: array<string, string>}>
     */
    public function readRows(string $path, string $ext): array
    {
        $reader = $ext === 'xlsx' ? new XlsxReader : new CsvReader;
        $reader->open($path);

        $headers = [];
        $rows = [];
        $rowIndex = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rowIndex++;
                    $cells = array_map(
                        fn ($cell) => is_scalar($cell->getValue()) ? trim((string) $cell->getValue()) : '',
                        $row->getCells()
                    );

                    // Lewati baris kosong di awal atau di tengah
                    if (count(array_filter($cells, fn ($v) => $v !== '')) === 0) {
                        continue;
                    }

                    if (empty($headers)) {
                        $headers = array_map(function ($h) {
                            $h = preg_replace('/^\xEF\xBB\xBF/', '', $h);

                            return strtolower(trim(str_replace(' ', '_', (string) $h)));
                        }, $cells);

                        continue;
                    }

                    $assoc = [];
                    foreach ($headers as $idx => $key) {
                        if ($key !== '') {
                            $assoc[$key] = $cells[$idx] ?? '';
                        }
                    }

                    $rows[] = [
                        'row_number' => $rowIndex,
                        'data' => $assoc,
                    ];
                }
                break; // Hanya sheet pertama
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }
}
