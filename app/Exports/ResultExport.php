<?php
namespace App\Exports;

use App\Models\Result;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ResultExport implements FromQuery, WithHeadings
{
    public function query()
    {
        return Result::query()->select([
            'npa', 'nxx', 'rate_inter', 'inter_source',
            'rate_intra', 'intra_source', 'is_same'
        ]);
    }

    public function headings(): array
    {
        return [
            'NPA', 'NXX', 'Rate Inter', 'Inter Source',
            'Rate Intra', 'Intra Source', 'Is Same'
        ];
    }
}
