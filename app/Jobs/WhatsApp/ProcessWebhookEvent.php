<?php

namespace App\Jobs\WhatsApp;

use App\Models\WhatsAppWebhookEvent;
use App\Services\WhatsApp\WebhookService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessWebhookEvent implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly WhatsAppWebhookEvent $event) {}

    public function handle(WebhookService $service): void
    {
        $service->process($this->event);
    }
}
