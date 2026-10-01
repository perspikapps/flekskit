<?php

/**
 * GithubRepositoriesEvent
 *
 * @description Typed event fired when a GitHub `installation_repositories` webhook
 *              is received. Extends GithubAppEvent with no additional properties;
 *              listeners read the action (added, removed) and payload from the parent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

/**
 * Event dispatched for GitHub "installation_repositories" webhook payloads.
 *
 * The changed repositories are available at `$event->payload['repositories_added']`
 * and `$event->payload['repositories_removed']`.
 */
class GithubRepositoriesEvent extends GithubAppEvent {}
