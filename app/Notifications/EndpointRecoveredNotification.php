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
            ->subject("[RECOVERED] {$this->endpoint->name} (Incident #{$this->incident->id})")
            ->view('emails.endpoint-status', [
                'status' => 'recovered',
                'heading' => 'Endpoint Back Online',
                'summary' => "Your monitored endpoint \"{$this->endpoint->name}\" has recovered and is passing health checks.",
                'endpoint' => $this->endpoint,
                'incident' => $this->incident,
                'duration' => $duration,
            ]);
    }
}
