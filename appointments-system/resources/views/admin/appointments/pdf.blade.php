<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Appointments Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .stats {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .stat-item {
            display: table-cell;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4f46e5;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Appointments Report</h1>
        <p>Generated on: {{ now()->format('F d, Y \a\t g:i A') }}</p>
    </div>

    <div class="stats">
        <div class="stat-item">
            <strong>Total:</strong> {{ $stats['total'] }}
        </div>
        <div class="stat-item">
            <strong>Pending:</strong> {{ $stats['pending'] }}
        </div>
        <div class="stat-item">
            <strong>Approved:</strong> {{ $stats['approved'] }}
        </div>
        <div class="stat-item">
            <strong>Rejected:</strong> {{ $stats['rejected'] }}
        </div>
        <div class="stat-item">
            <strong>Cancelled:</strong> {{ $stats['cancelled'] }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Client Name</th>
                <th>User</th>
                <th>Date & Time</th>
                <th>Purpose</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($appointments as $appointment)
                <tr>
                    <td>{{ $appointment->id }}</td>
                    <td>{{ $appointment->client_name }}</td>
                    <td>{{ $appointment->user->name ?? 'N/A' }}<br><small>{{ $appointment->user->email ?? '' }}</small></td>
                    <td>{{ $appointment->appointment_date->format('M d, Y H:i') }}</td>
                    <td>{{ $appointment->purpose }}</td>
                    <td>{{ ucfirst($appointment->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">No appointments found</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>This report was generated automatically by the Appointment Tracking System</p>
    </div>
</body>
</html>

