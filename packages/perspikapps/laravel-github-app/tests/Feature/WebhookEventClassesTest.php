<?php

use Perspikapps\LaravelGithubApp\Events\GithubAppEvent;
use Perspikapps\LaravelGithubApp\Services\EventHandlerService;

it('maps every known webhook event to an existing typed event class', function (string $eventName) {
    $class = (new EventHandlerService)->getEventClassForName($eventName);

    expect(class_exists($class))->toBeTrue()
        ->and(is_a($class, GithubAppEvent::class, true))->toBeTrue();
})->with(GithubAppEvent::KNOWN_EVENT_TYPES);
