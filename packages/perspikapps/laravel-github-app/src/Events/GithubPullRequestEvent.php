<?php

/**
 * GithubPullRequestEvent
 *
 * @description Typed event fired when a GitHub "pull_request" webhook is received.
 *              Extends GithubAppEvent with no additional properties; listeners
 *              read the action and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "pull_request" webhook payloads.
 *
 * The pull request is available at `$event->payload['pull_request']` and the action (e.g. "closed") at `$event->action`.
 */
class GithubPullRequestEvent extends GithubAppEvent {}
