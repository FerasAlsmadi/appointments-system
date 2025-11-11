<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentStatusChanged extends Notification implements ShouldBroadcast
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Appointment $appointment,
        public string $oldStatus
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toBroadcast(object $notifiable): array
    {
        return [
            'id' => $this->id,
            'type' => get_class($this),
            'data' => $this->toArray($notifiable),
            'read_at' => null,
        ];
    }

    /**
     * Get the type of the notification being broadcast.
     *
     * @return string
     */
    public function broadcastType(): string
    {
        return 'appointment.status.changed';
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $statusColors = [
            'approved' => 'success',
            'rejected' => 'error',
            'cancelled' => 'default',
            'pending' => 'warning',
        ];

        $statusColor = $statusColors[$this->appointment->status] ?? 'default';

        return (new MailMessage)
            ->subject('Appointment Status Updated: ' . ucfirst($this->appointment->status))
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Your appointment status has been updated.')
            ->line('**Appointment Details:**')
            ->line('- **Client Name:** ' . $this->appointment->client_name)
            ->line('- **Date & Time:** ' . $this->appointment->appointment_date->format('F d, Y \a\t g:i A'))
            ->line('- **Purpose:** ' . $this->appointment->purpose)
            ->line('- **Previous Status:** ' . ucfirst($this->oldStatus))
            ->line('- **New Status:** **' . ucfirst($this->appointment->status) . '**')
            ->action('View Appointment', route('user.appointments.index'))
            ->line('Thank you for using our appointment system!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'client_name' => $this->appointment->client_name,
            'appointment_date' => $this->appointment->appointment_date->toDateTimeString(),
            'old_status' => $this->oldStatus,
            'new_status' => $this->appointment->status,
            'message' => 'Your appointment status has been changed from ' . ucfirst($this->oldStatus) . ' to ' . ucfirst($this->appointment->status),
        ];
    }
}
