<?php

namespace App\Notifications;

use App\Models\Incident;
use App\Models\MonitoredEndpoint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EndpointRecoveredNotification extends Notification implements ShouldQueue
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
        $duration = $this->incident->opened_at && $this->incident->resolved_at
            ? $this->incident->opened_at->diffForHumans($this->incident->resolved_at, true)
            : 'unknown';

        return (new MailMessage)
            ->success()
            ->subject("[RECOVERED] {$this->endpoint->name} (Incident #{$this->incident->id})")
            ->line("Your monitored endpoint \"{$this->endpoint->name}\" has recovered.")
            ->line("URL: {$this->endpoint->url}")
            ->line("Outage duration: {$duration}")
            ->line('Resolved at: '.$this->incident->resolved_at?->toDayDateTimeString());
    }
}
