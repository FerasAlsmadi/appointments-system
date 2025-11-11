<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserAppointmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        if (auth()->user()->role === 'admin') {
            return redirect('/admin/appointments');
        }
        return view('dashboard');
    })->name('dashboard');

    // Notification Routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // User Appointment Routes (accessible to all authenticated users)
    Route::prefix('user')->name('user.')->group(function () {
        Route::resource('appointments', UserAppointmentController::class);
    });

    // Admin Appointment Routes (only accessible to admins)
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('appointments/calendar', [AppointmentController::class, 'calendar'])->name('appointments.calendar');
        Route::get('appointments/json', [AppointmentController::class, 'calendarJson'])->name('appointments.json');
        Route::get('appointments/reports', [AppointmentController::class, 'reports'])->name('appointments.reports');
        Route::get('appointments/chart/status', [AppointmentController::class, 'getStatusChartData'])->name('appointments.chart.status');
        Route::get('appointments/chart/monthly', [AppointmentController::class, 'getMonthlyChartData'])->name('appointments.chart.monthly');
        Route::get('appointments/export/excel', [AppointmentController::class, 'exportExcel'])->name('appointments.export.excel');
        Route::get('appointments/export/pdf', [AppointmentController::class, 'exportPdf'])->name('appointments.export.pdf');
        Route::resource('appointments', AppointmentController::class);
    });
});
