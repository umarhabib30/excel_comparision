<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ResultExportFromTxt implements FromArray, WithHeadings
{
    protected $filePath;
    protected $data = [];

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
        $this->parseTxt();
    }

    protected function parseTxt()
    {
        if (!file_exists($this->filePath)) {
            return;
        }

        $handle = fopen($this->filePath, 'r');
        if (!$handle) {
            return;
        }

        $isFirstRow = true;
        while (($line = fgetcsv($handle, 0, "\t")) !== false) {
            if ($isFirstRow) {
                $isFirstRow = false;
                continue; // skip header
            }
            $this->data[] = $line;
        }

        fclose($handle);
    }

    public function array(): array
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NPA', 'NXX', 'Rate_Inter', 'Inter_Source', 'Rate_Intra', 'Intra_Source', 'Is_Same'];
    }
}
