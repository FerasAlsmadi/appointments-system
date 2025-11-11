<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Styles -->
        @livewireStyles
        @stack('styles')
    </head>
    <body class="font-sans antialiased">
        <x-banner />

        <div class="min-h-screen bg-gray-100">
            @livewire('navigation-menu')

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>

        @stack('modals')
        @stack('scripts')

        @livewireScripts

        @auth
        <script>
            // Real-time notification listener
            if (window.Echo && typeof window.Echo.private === 'function') {
                window.Echo.private('App.Models.User.{{ auth()->id() }}')
                    .notification((notification) => {
                        // Show browser notification if permission granted
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('Appointment Status Updated', {
                                body: notification.data.message || 'Your appointment status has been updated.',
                                icon: '/favicon.ico'
                            });
                        }

                        // Update notification badge
                        updateNotificationBadge();

                        // Show toast notification
                        showToastNotification(notification.data.message || 'Your appointment status has been updated.');
                    });

                // Request notification permission
                if ('Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission();
                }
            }

            function updateNotificationBadge() {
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

            function showToastNotification(message) {
                // Create toast element
                const toast = document.createElement('div');
                toast.className = 'fixed top-4 right-4 bg-indigo-600 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center space-x-2';
                toast.innerHTML = `
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(toast);

                // Remove toast after 5 seconds
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.5s';
                    setTimeout(() => {
                        document.body.removeChild(toast);
                    }, 500);
                }, 5000);
            }
        </script>
        @endauth
    </body>
</html>
