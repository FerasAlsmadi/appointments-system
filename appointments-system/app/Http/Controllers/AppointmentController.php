<?php

namespace App\Http\Controllers;

use App\Exports\AppointmentsExport;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentStatusChanged;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $appointments = Appointment::with('user')->orderBy('appointment_date', 'desc')->get();
        return view('admin.appointments.index', compact('appointments'));
    }

    /**
     * Display the calendar view.
     */
    public function calendar()
    {
        return view('admin.appointments.calendar');
    }

    /**
     * Return appointments as JSON for FullCalendar.
     */
    public function calendarJson()
    {
        $appointments = Appointment::with('user')->get()->map(function ($appointment) {
            return [
                'id' => $appointment->id,
                'title' => $appointment->client_name . ' - ' . $appointment->user->name,
                'start' => $appointment->appointment_date->toISOString(),
                'status' => $appointment->status,
                'url' => route('admin.appointments.edit', $appointment->id),
                'color' => $this->getStatusColor($appointment->status),
            ];
        });

        return response()->json($appointments);
    }

    /**
     * Get color based on appointment status.
     */
    private function getStatusColor($status)
    {
        return match($status) {
            'approved' => '#10b981', // green
            'rejected' => '#ef4444', // red
            'cancelled' => '#6b7280', // gray
            default => '#f59e0b', // yellow (pending)
        };
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::all();
        return view('admin.appointments.create', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'appointment_date' => 'required|date',
            'purpose' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id',
            'status' => 'required|in:pending,approved,rejected,cancelled',
        ]);

        $appointment = Appointment::create($validated);

        // Send notification if status is not pending
        if ($validated['status'] !== 'pending') {
            try {
                $user = User::find($validated['user_id']);
                if ($user) {
                    $user->notify(new AppointmentStatusChanged($appointment, 'pending'));
                }
            } catch (\Exception $e) {
                Log::error('Failed to send notification: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Appointment $appointment)
    {
        $appointment->load('user');
        return view('admin.appointments.show', compact('appointment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Appointment $appointment)
    {
        $users = User::all();
        return view('admin.appointments.edit', compact('appointment', 'users'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'appointment_date' => 'required|date',
            'purpose' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id',
            'status' => 'required|in:pending,approved,rejected,cancelled',
        ]);

        $oldStatus = $appointment->status;
        $appointment->update($validated);

        // Send notification if status changed
        if ($oldStatus !== $validated['status']) {
            try {
                $appointment->refresh(); // Refresh to get updated data
                $user = $appointment->user;
                if ($user) {
                    $user->notify(new AppointmentStatusChanged($appointment, $oldStatus));
                }
            } catch (\Exception $e) {
                Log::error('Failed to send notification: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Appointment $appointment)
    {
        $appointment->delete();

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment deleted successfully.');
    }

    /**
     * Display reports page with charts.
     */
    public function reports()
    {
        return view('admin.appointments.reports');
    }

    /**
     * Get chart data for appointments by status.
     */
    public function getStatusChartData(Request $request)
    {
        $query = Appointment::selectRaw('status, COUNT(*) as count')
            ->groupBy('status');

        // Apply filters if provided and not empty
        if ($request->filled('start_date')) {
            $query->where('appointment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('appointment_date', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $data = $query->get()->map(function ($item) {
            return [
                'label' => ucfirst($item->status),
                'count' => $item->count,
            ];
        });

        return response()->json($data);
    }

    /**
     * Get chart data for appointments by month.
     */
    public function getMonthlyChartData(Request $request)
    {
        $query = Appointment::selectRaw('DATE_FORMAT(appointment_date, "%Y-%m") as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month');

        // Apply filters if provided and not empty
        if ($request->filled('start_date')) {
            $query->where('appointment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('appointment_date', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $data = $query->get()->map(function ($item) {
            return [
                'month' => $item->month,
                'count' => $item->count,
            ];
        });

        return response()->json($data);
    }

    /**
     * Export appointments to Excel.
     */
    public function exportExcel(Request $request)
    {
        $query = Appointment::with('user');

        // Apply filters if provided and not empty
        if ($request->filled('start_date')) {
            $query->where('appointment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('appointment_date', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $appointments = $query->orderBy('appointment_date', 'desc')->get();

        $filename = 'appointments_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new AppointmentsExport($appointments), $filename);
    }

    /**
     * Export appointments to PDF.
     */
    public function exportPdf(Request $request)
    {
        $query = Appointment::with('user');

        // Apply filters if provided and not empty
        if ($request->filled('start_date')) {
            $query->where('appointment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('appointment_date', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $appointments = $query->orderBy('appointment_date', 'desc')->get();

        $stats = [
            'total' => $appointments->count(),
            'pending' => $appointments->where('status', 'pending')->count(),
            'approved' => $appointments->where('status', 'approved')->count(),
            'rejected' => $appointments->where('status', 'rejected')->count(),
            'cancelled' => $appointments->where('status', 'cancelled')->count(),
        ];

        $pdf = Pdf::loadView('admin.appointments.pdf', compact('appointments', 'stats'))
            ->setPaper('a4', 'landscape');

        $filename = 'appointments_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }
}
