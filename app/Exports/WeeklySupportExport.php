<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WeeklySupportExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithStyles, WithStrictNullComparison
{
    public function __construct(private array $weeks)
    {
    }

    public function array(): array
    {
        $output = [];
        foreach ($this->weeks as $week) {
            $output[] = [$week['start'].' - '.$week['end']];
            $output[] = ['Nama', 'Posisi', ...array_pad($week['dates'], 7, ''), 'Total WD', 'Total OFF', 'Remarks'];
            foreach ($week['employees'] as $row) {
                $output[] = [
                    $row['name'], $row['position'], ...array_pad($row['days'], 7, ''),
                    $row['total_work'], $row['total_off'], $row['remarks'],
                ];
            }
            $output[] = [];
        }
        return $output;
    }

    public function styles(Worksheet $sheet)
    {
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setWidth(in_array($col, ['J', 'K']) ? 13 : 24);
        }
        $sheet->getStyle('A1:L'.$sheet->getHighestRow())->getAlignment()->setWrapText(true)->setVertical('center');
        $line = 1;
        foreach ($this->weeks as $week) {
            $sheet->getStyle("A$line:L".($line + 1))->getFont()->setBold(true);
            $sheet->getStyle("A$line:L".($line + 1))->getFill()->setFillType('solid')->getStartColor()->setRGB('DBEAFE');
            $line += count($week['employees']) + 3;
        }
        return [];
    }
}
