<?php

/**
 * GithubReleaseEvent
 *
 * @description Typed event fired when a GitHub release webhook is received.
 *              Extends GithubAppEvent with no additional properties; listeners
 *              read the action (e.g. "published") and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "release" webhook payloads.
 *
 * The release data is available at `$event->payload['release']`
 * and the action (e.g. "published", "created") at `$event->action`.
 */
class GithubReleaseEvent extends GithubAppEvent {}
