<?php

/**
 * GithubPushEvent
 *
 * @description Typed event fired when a GitHub "push" webhook is received.
 *              Extends GithubAppEvent with no additional properties; listeners
 *              read the action and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "push" webhook payloads.
 *
 * The pushed ref is available at `$event->payload['ref']` and the commits at `$event->payload['commits']`.
 */
class GithubPushEvent extends GithubAppEvent {}
