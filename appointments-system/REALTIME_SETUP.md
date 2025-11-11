# Real-Time Notifications Setup Guide

## Overview
The appointment system now supports real-time notifications using Laravel Broadcasting with Pusher. When an appointment status changes, users receive instant notifications via WebSockets.

## Features
- ✅ Real-time notification delivery
- ✅ Browser push notifications (with permission)
- ✅ Toast notifications in the UI
- ✅ Automatic badge count updates
- ✅ Works alongside email and database notifications

## Setup Instructions

### Option 1: Using Pusher (Recommended for Production)

1. **Sign up for Pusher**
   - Visit [https://pusher.com](https://pusher.com)
   - Create a free account
   - Create a new app/channel

2. **Get Your Pusher Credentials**
   - App ID
   - App Key
   - App Secret
   - Cluster (e.g., `mt1`, `eu`, `ap1`)

3. **Configure Environment Variables**
   Add the following to your `.env` file:
   ```env
   BROADCAST_CONNECTION=pusher
   
   PUSHER_APP_ID=your_app_id
   PUSHER_APP_KEY=your_app_key
   PUSHER_APP_SECRET=your_app_secret
   PUSHER_APP_CLUSTER=mt1
   
   VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
   VITE_PUSHER_HOST="${PUSHER_HOST}"
   VITE_PUSHER_PORT="${PUSHER_PORT}"
   VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
   VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
   ```

4. **Clear Cache**
   ```bash
   php artisan config:cache
   php artisan route:cache
   ```

5. **Rebuild Assets**
   ```bash
   npm run build
   ```

### Option 2: Using Laravel Reverb (Development)

Laravel Reverb is a WebSocket server built for Laravel. For local development:

1. **Install Reverb**
   ```bash
   composer require laravel/reverb
   php artisan reverb:install
   ```

2. **Configure Environment**
   ```env
   BROADCAST_CONNECTION=reverb
   
   REVERB_APP_ID=my-app-id
   REVERB_APP_KEY=my-app-key
   REVERB_APP_SECRET=my-app-secret
   REVERB_HOST=localhost
   REVERB_PORT=8080
   REVERB_SCHEME=http
   ```

3. **Start Reverb Server**
   ```bash
   php artisan reverb:start
   ```

### Option 3: Disable Broadcasting (Testing Without Real-Time)

If you want to test without real-time notifications:

1. **Configure Environment**
   ```env
   BROADCAST_CONNECTION=log
   ```

2. **Clear Cache**
   ```bash
   php artisan config:cache
   ```

   Note: Notifications will still be sent via email and stored in the database, but won't appear in real-time.

## How It Works

1. **Notification Broadcasting**
   - When an appointment status changes, the `AppointmentStatusChanged` notification is sent
   - The notification implements `ShouldBroadcast` interface
   - It broadcasts to the user's private channel: `App.Models.User.{userId}`

2. **Frontend Listening**
   - The frontend uses Laravel Echo to listen to the user's private channel
   - When a notification is received:
     - Browser notification is shown (if permission granted)
     - Toast notification appears in the UI
     - Notification badge count is updated automatically

3. **Security**
   - Private channels require authentication
   - Users can only listen to their own notification channel
   - Authorization is handled in `routes/channels.php`

## Testing Real-Time Notifications

1. **Enable Broadcasting** (configure Pusher or Reverb as above)

2. **Open Two Browser Windows**
   - Window 1: Login as Admin
   - Window 2: Login as Regular User

3. **Test Notification**
   - In Admin window: Create or update an appointment for the regular user
   - In User window: You should see:
     - Toast notification appears immediately
     - Browser notification (if permission granted)
     - Notification badge count updates

4. **Grant Browser Notification Permission**
   - The browser will prompt for notification permission
   - Click "Allow" to enable browser notifications

## Troubleshooting

### Notifications Not Appearing in Real-Time

1. **Check Broadcasting Configuration**
   ```bash
   php artisan config:show broadcasting
   ```

2. **Verify Pusher/Reverb is Running**
   - For Pusher: Check your Pusher dashboard
   - For Reverb: Ensure `php artisan reverb:start` is running

3. **Check Browser Console**
   - Open Developer Tools (F12)
   - Check Console for any errors
   - Check Network tab for WebSocket connections

4. **Verify Environment Variables**
   ```bash
   php artisan config:clear
   php artisan config:cache
   ```

### Browser Notifications Not Working

1. **Check Permission**
   - Browser must have granted notification permission
   - Check browser settings for the site

2. **HTTPS Required**
   - Browser notifications require HTTPS in production
   - Use HTTP for local development

### WebSocket Connection Issues

1. **Check Firewall**
   - Ensure WebSocket ports are open
   - For Pusher: Usually port 443 (HTTPS)
   - For Reverb: Port specified in config (default 8080)

2. **Check CORS Settings**
   - Ensure your domain is allowed in Pusher settings
   - Check Laravel CORS configuration

## Performance Optimization

- **Queue Notifications**: For better performance, consider queueing notifications:
  ```php
  // In AppointmentStatusChanged notification
  public $queue = 'notifications';
  ```

- **Cache Configuration**: Always cache configuration in production:
  ```bash
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

## Two-Factor Authentication (2FA)

2FA is already enabled via Laravel Jetstream. Users can enable it from their profile page:
- Navigate to Profile Settings
- Enable Two-Factor Authentication
- Scan QR code with authenticator app
- Enter verification code

## Support

For issues or questions:
1. Check Laravel Broadcasting documentation
2. Check Pusher documentation
3. Review application logs: `storage/logs/laravel.log`

