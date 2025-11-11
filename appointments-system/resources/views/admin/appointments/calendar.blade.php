<x-app-layout>
    @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css" rel="stylesheet" />
    @endpush

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Appointments Calendar') }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('admin.appointments.index') }}" 
                   class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                    List View
                </a>
                <a href="{{ route('admin.appointments.create') }}" 
                   class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                    Create New Appointment
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- View Toggle Buttons -->
            <div class="mb-4 flex justify-end items-center">
                <div class="inline-flex rounded-lg bg-gray-100 p-1" role="group">
                    <a href="{{ route('admin.appointments.index') }}" 
                       class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-700 rounded-md hover:bg-gray-200 transition-colors duration-150">
                        <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                        </svg>
                        List View
                    </a>
                    <a href="{{ route('admin.appointments.calendar') }}" 
                       class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-indigo-600 rounded-md shadow-sm hover:bg-indigo-700 transition-colors duration-150">
                        <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Calendar View
                    </a>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <!-- Status Legend -->
                <div class="mb-4 flex flex-wrap gap-4 text-sm">
                    <div class="flex items-center">
                        <span class="inline-block w-4 h-4 rounded mr-2" style="background-color: #f59e0b;"></span>
                        <span>Pending</span>
                    </div>
                    <div class="flex items-center">
                        <span class="inline-block w-4 h-4 rounded mr-2" style="background-color: #10b981;"></span>
                        <span>Approved</span>
                    </div>
                    <div class="flex items-center">
                        <span class="inline-block w-4 h-4 rounded mr-2" style="background-color: #ef4444;"></span>
                        <span>Rejected</span>
                    </div>
                    <div class="flex items-center">
                        <span class="inline-block w-4 h-4 rounded mr-2" style="background-color: #6b7280;"></span>
                        <span>Cancelled</span>
                    </div>
                </div>

                <!-- Calendar Container -->
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: '{{ route("admin.appointments.json") }}',
                eventClick: function(info) {
                    // Open edit page when clicking on an event
                    if (info.event.url) {
                        window.location.href = info.event.url;
                        return false;
                    }
                },
                eventDisplay: 'block',
                height: 'auto',
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                }
            });
            calendar.render();
        });
    </script>
    @endpush
</x-app-layout>

