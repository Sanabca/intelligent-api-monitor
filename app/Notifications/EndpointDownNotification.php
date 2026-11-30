<?php

namespace App\Notifications;

use App\Models\Incident;
use App\Models\MonitoredEndpoint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EndpointDownNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public MonitoredEndpoint $endpoint,
        public Incident $incident,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->error()
            ->subject("[DOWN] {$this->endpoint->name} (Incident #{$this->incident->id})")
            ->line("Your monitored endpoint \"{$this->endpoint->name}\" is down.")
            ->line("URL: {$this->endpoint->url}")
            ->line("Consecutive failures: {$this->incident->consecutive_failures}")
            ->line('Error: '.($this->incident->error_summary ?? 'Unknown error'))
            ->line('Detected at: '.$this->incident->opened_at?->toDayDateTimeString());
    }
}
