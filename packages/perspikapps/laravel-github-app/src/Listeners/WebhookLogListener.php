<?php

/**
 * WebhookLogListener
 *
 * @description Listener that logs every GitHub webhook event to the database.
 *              Delegates to the LogWebhookEvent action which encapsulates the
 *              persistence logic and can be reused by other callers.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\LogWebhookEvent;
use Perspikapps\LaravelGithubApp\Events\WebhookReceivedEvent;

class WebhookLogListener
{
    /**
     * @param  LogWebhookEvent  $logAction  Action that persists the log entry.
     */
    public function __construct(protected LogWebhookEvent $logAction) {}

    /**
     * Handle the event.
     */
    public function handle(WebhookReceivedEvent $event): void
    {
        $this->logAction->handle(
            $event->app,
            $event->installation,
            $event->eventName,
            $event->action,
            $event->targetId,
            $event->payload,
            $event->deliveryId,
            $event->repositoryId,
        );
    }
}
