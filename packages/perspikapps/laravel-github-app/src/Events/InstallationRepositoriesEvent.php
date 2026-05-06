<?php

/**
 * InstallationRepositoriesEvent
 *
 * @description Event dispatched when a GitHub `installation_repositories` webhook
 *              is received.  This event covers two actions:
 *                - added   : repositories were granted access to the installation.
 *                - removed : repositories had their access revoked.
 *
 *              See: https://docs.github.com/en/webhooks/webhook-events-and-payloads#installation_repositories
 */

namespace Perspikapps\LaravelGithubApp\Events;

class InstallationRepositoriesEvent extends GithubAppEvent {}
