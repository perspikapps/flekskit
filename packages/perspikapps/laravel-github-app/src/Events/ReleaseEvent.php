<?php

/**
 * ReleaseEvent
 *
 * @description Fired when a GitHub release webhook event is received.
 * Consumed by SynoPkgHub to import new Synology package versions.
 */

namespace Perspikapps\LaravelGithubApp\Events;

class ReleaseEvent extends GithubAppEvent {}
