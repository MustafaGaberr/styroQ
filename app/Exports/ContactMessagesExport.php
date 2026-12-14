<?php

namespace App\Exports;

use Carbon\Carbon;
use Generator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ContactMessagesExport extends StringValueBinder implements FromGenerator, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    public function headings(): array
    {
        return ['Name', 'Phone', 'Email', 'Time (GMT)', 'Message'];
    }

    public function generator(): Generator
    {
        $messages = DB::table('contact_us')
            ->select('name', 'phone', 'email', 'created_at', 'message')
            ->latest()
            ->orderByDesc('id')
            ->cursor();

        foreach ($messages as $message) {
            yield [
                $message->name,
                $message->phone,
                $message->email,
                $message->created_at === null ? null : Carbon::parse($message->created_at, 'GMT')->utc()->format('Y-m-d h:i A'),
                $message->message,
            ];
        }
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getDefaultColumnDimension()->setWidth(25);
        $sheet->getDefaultRowDimension()->setRowHeight(15);

        return null;
    }
}
