<?php

/**
 * GithubIssueEvent
 *
 * @description Typed event fired when a GitHub "issues" webhook is received.
 *              Extends GithubAppEvent with no additional properties; listeners
 *              read the action and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "issues" webhook payloads.
 *
 * The issue is available at `$event->payload['issue']` and the action (e.g. "opened") at `$event->action`.
 */
class GithubIssueEvent extends GithubAppEvent {}
