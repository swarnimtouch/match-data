<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\GamePlay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard with summary count cards.
     */
    public function index(): View
    {
        $istStart = now('Asia/Kolkata')->startOfDay()->utc();
        $istEnd = now('Asia/Kolkata')->endOfDay()->utc();

        $totalDoctors = Doctor::count();
        $todayDoctors = Doctor::whereBetween('created_at', [$istStart, $istEnd])->count();
        $completedGames = Doctor::whereNotNull('game_completed_at')->count();
        $totalRoundsPlayed = GamePlay::count();

        return view('admin.dashboard', [
            'totalDoctors' => $totalDoctors,
            'todayDoctors' => $todayDoctors,
            'completedGames' => $completedGames,
            'totalRoundsPlayed' => $totalRoundsPlayed,
        ]);
    }

    /**
     * Display the doctor registrations table page.
     */
    public function doctors(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $doctors = Doctor::query()
            ->with('gamePlays')
            ->withCount('gamePlays')
            ->search($search)
            ->latest()
            ->get();

        return view('admin.doctors', [
            'doctors' => $doctors,
            'search' => $search,
        ]);
    }

    /**
     * Delete a doctor record from the database.
     */
    public function destroy(Doctor $doctor): RedirectResponse
    {
        $doctor->delete();

        return redirect()
            ->route('admin.doctors.index')
            ->with('success', 'Doctor record deleted successfully.');
    }

    /**
     * Download the doctor listing as an Excel (.xlsx) file with IST timestamps.
     */
    public function exportExcel(Request $request): StreamedResponse|RedirectResponse
    {
        $search = trim((string) $request->query('search', ''));

        $doctors = Doctor::query()
            ->withCount('gamePlays')
            ->search($search)
            ->latest()
            ->get();

        if ($doctors->isEmpty()) {
            return redirect()
                ->route('admin.doctors.index')
                ->withErrors(['export' => 'No doctor records available to export.']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Doctors');

        $headers = [
            'Sr. No.',
            'Doctor Name',
            'Mobile Number',
            'Degree',
            'City',
            'Total Plays',
            'Latest Score',
            'Attempts',
            'Time Taken',
            'Game Status',
            'Registered At (IST)',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'A3238E'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $row = 2;
        foreach ($doctors as $index => $doctor) {
            $sheet->setCellValue("A{$row}", $index + 1);
            $sheet->setCellValueExplicit("B{$row}", $doctor->doctor_name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $doctor->mobile_number, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $doctor->degree, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", $doctor->city, DataType::TYPE_STRING);
            $sheet->setCellValue("F{$row}", $doctor->game_plays_count ?? 0);
            $sheet->setCellValue("G{$row}", $doctor->score ?? '-');
            $sheet->setCellValue("H{$row}", $doctor->attempts ?? '-');
            $sheet->setCellValueExplicit("I{$row}", $doctor->formatted_duration, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit(
                "J{$row}",
                $doctor->game_completed_at ? 'Completed' : 'Pending',
                DataType::TYPE_STRING
            );
            $sheet->setCellValue(
                "K{$row}",
                $doctor->created_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? ''
            );
            $row++;
        }

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $fileName = 'doctor_list.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
