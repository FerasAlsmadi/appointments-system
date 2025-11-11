<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Notifications') }}
            </h2>
            @if($unreadCount > 0)
                <button type="button" 
                        onclick="markAllAsRead()"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
                    Mark All as Read
                </button>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                @if($notifications->count() > 0)
                    <div class="divide-y divide-gray-200">
                        @foreach($notifications as $notification)
                            <div id="notification-{{ $notification->id }}" class="p-6 hover:bg-gray-50 transition-colors duration-150 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50' }}">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            @if(!$notification->read_at)
                                                <span id="indicator-{{ $notification->id }}" class="flex-shrink-0 w-2 h-2 bg-indigo-600 rounded-full"></span>
                                            @endif
                                            <p class="text-sm font-medium text-gray-900">
                                                {{ $notification->data['message'] ?? 'Appointment status updated' }}
                                            </p>
                                        </div>
                                        
                                        <div class="mt-2 text-sm text-gray-600 space-y-1">
                                            @if(isset($notification->data['client_name']))
                                                <p><strong>Client:</strong> {{ $notification->data['client_name'] }}</p>
                                            @endif
                                            @if(isset($notification->data['appointment_date']))
                                                <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($notification->data['appointment_date'])->format('F d, Y \a\t g:i A') }}</p>
                                            @endif
                                            @if(isset($notification->data['old_status']) && isset($notification->data['new_status']))
                                                <p>
                                                    <strong>Status:</strong> 
                                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">{{ ucfirst($notification->data['old_status']) }}</span>
                                                    <span class="mx-1">→</span>
                                                    <span class="px-2 py-1 text-xs rounded-full 
                                                        @if($notification->data['new_status'] === 'approved') bg-green-100 text-green-800
                                                        @elseif($notification->data['new_status'] === 'rejected') bg-red-100 text-red-800
                                                        @elseif($notification->data['new_status'] === 'cancelled') bg-gray-100 text-gray-800
                                                        @else bg-yellow-100 text-yellow-800
                                                        @endif">
                                                        {{ ucfirst($notification->data['new_status']) }}
                                                    </span>
                                                </p>
                                            @endif
                                        </div>
                                        
                                        <p class="mt-2 text-xs text-gray-500">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                    
                                    <div class="ml-4 flex-shrink-0">
                                        @if(!$notification->read_at)
                                            <button type="button" 
                                                    onclick="markAsRead('{{ $notification->id }}', this)"
                                                    class="text-xs text-indigo-600 hover:text-indigo-900 mark-read-btn">
                                                Mark as read
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $notifications->links() }}
                    </div>
                @else
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No notifications</h3>
                        <p class="mt-1 text-sm text-gray-500">You don't have any notifications yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Get CSRF token from meta tag
        function getCsrfToken() {
            const metaTag = document.querySelector('meta[name="csrf-token"]');
            return metaTag ? metaTag.getAttribute('content') : '';
        }

        function markAsRead(notificationId, buttonElement) {
            // Disable button to prevent multiple clicks
            buttonElement.disabled = true;
            buttonElement.textContent = 'Marking...';

            fetch(`/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update notification styling
                    const notificationDiv = document.getElementById(`notification-${notificationId}`);
                    if (notificationDiv) {
                        notificationDiv.classList.remove('bg-blue-50');
                        notificationDiv.classList.add('bg-white');
                    }

                    // Remove unread indicator
                    const indicator = document.getElementById(`indicator-${notificationId}`);
                    if (indicator) {
                        indicator.remove();
                    }

                    // Remove the "Mark as read" button
                    buttonElement.remove();

                    // Update unread count in navigation
                    updateNotificationBadge();

                    // Update "Mark All as Read" button if needed
                    checkUnreadCount();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                buttonElement.disabled = false;
                buttonElement.textContent = 'Mark as read';
                alert('Failed to mark notification as read. Please try again.');
            });
        }

        function markAllAsRead() {
            const button = event.target;
            button.disabled = true;
            button.textContent = 'Marking...';

            fetch('/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update all notifications styling
                    document.querySelectorAll('[id^="notification-"]').forEach(div => {
                        div.classList.remove('bg-blue-50');
                        div.classList.add('bg-white');
                    });

                    // Remove all unread indicators
                    document.querySelectorAll('[id^="indicator-"]').forEach(indicator => {
                        indicator.remove();
                    });

                    // Remove all "Mark as read" buttons
                    document.querySelectorAll('.mark-read-btn').forEach(btn => {
                        btn.remove();
                    });

                    // Hide "Mark All as Read" button
                    button.style.display = 'none';

                    // Update unread count in navigation
                    updateNotificationBadge();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                button.disabled = false;
                button.textContent = 'Mark All as Read';
                alert('Failed to mark all notifications as read. Please try again.');
            });
        }

        function updateNotificationBadge() {
            // Fetch updated unread count and update the badge
            fetch('/notifications/unread-count', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                // Update desktop badge
                const badge = document.querySelector('[data-notification-badge]');
                if (badge) {
                    if (data.count > 0) {
                        badge.textContent = data.count > 9 ? '9+' : data.count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }

                // Update mobile badge
                const mobileBadge = document.querySelector('[data-notification-badge-mobile]');
                if (mobileBadge) {
                    if (data.count > 0) {
                        mobileBadge.textContent = data.count > 9 ? '9+' : data.count;
                        mobileBadge.style.display = 'inline-flex';
                    } else {
                        mobileBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => {
                console.error('Error updating badge:', error);
            });
        }

        function checkUnreadCount() {
            // Check if there are any unread notifications left
            const unreadButtons = document.querySelectorAll('.mark-read-btn');
            const markAllButton = document.querySelector('button[onclick="markAllAsRead()"]');
            
            if (unreadButtons.length === 0 && markAllButton) {
                markAllButton.style.display = 'none';
            }
        }
    </script>
    @endpush
</x-app-layout>

