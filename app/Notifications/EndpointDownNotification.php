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
            ->subject("[DOWN] {$this->endpoint->name} (Incident #{$this->incident->id})")
            ->view('emails.endpoint-status', [
                'status' => 'down',
                'heading' => 'Endpoint Downtime Alert',
                'summary' => "Your monitored endpoint \"{$this->endpoint->name}\" is currently unreachable or failing health checks.",
                'endpoint' => $this->endpoint,
                'incident' => $this->incident,
            ]);
    }
}
