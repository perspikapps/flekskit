<?php

/**
 * GithubAppInstallationEvent
 *
 * @description Typed event fired when a GitHub `installation` webhook is received.
 *              Extends GithubAppEvent with no additional properties; listeners
 *              read the action (created, deleted, edited, suspend, unsuspend)
 *              and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "installation" webhook payloads.
 *
 * The installation data is available at `$event->payload['installation']`
 * and the action at `$event->action`.
 */
class GithubAppInstallationEvent extends GithubAppEvent {}
