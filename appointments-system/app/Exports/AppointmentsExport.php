<?php

namespace App\Exports;

use App\Models\Appointment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AppointmentsExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $appointments;

    public function __construct($appointments)
    {
        $this->appointments = $appointments;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return $this->appointments;
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID',
            'Client Name',
            'User Name',
            'User Email',
            'Appointment Date',
            'Purpose',
            'Status',
            'Created At',
        ];
    }

    /**
     * @param Appointment $appointment
     * @return array
     */
    public function map($appointment): array
    {
        return [
            $appointment->id,
            $appointment->client_name,
            $appointment->user->name ?? 'N/A',
            $appointment->user->email ?? 'N/A',
            $appointment->appointment_date->format('Y-m-d H:i:s'),
            $appointment->purpose,
            ucfirst($appointment->status),
            $appointment->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
