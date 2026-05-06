<?php

/**
 * WebhookLogListener
 *
 * @description Listener that logs every GitHub webhook event to the database.
 *              Delegates to the LogWebhookAction action which encapsulates the
 *              persistence logic and can be reused by other callers.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Perspikapps\LaravelGithubApp\Actions\LogWebhookAction;
use Perspikapps\LaravelGithubApp\Events\WebhookReceivedEvent;

class WebhookLogListener
{
    /**
     * @param  LogWebhookAction  $logAction  Action that persists the log entry.
     */
    public function __construct(protected LogWebhookAction $logAction) {}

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
