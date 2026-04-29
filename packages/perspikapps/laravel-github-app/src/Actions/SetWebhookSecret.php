<?php

declare(strict_types=1);

/**
 * SetWebhookSecret
 *
 * @description Set webhook secret for GitHub App installation
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use RuntimeException;

class SetWebhookSecret
{
    /**
     * Set webhook secret for a GitHub App installation.
     *
     * @param  GithubAppInstall  $installation  The GitHub App installation
     * @param  string|null  $webhookSecret  The webhook secret to set, or null to generate a random one
     *
     * @return string The webhook secret that was set
     */
    public function handle(GithubAppInstall $installation, ?string $webhookSecret = null): string
    {
        // Generate a random webhook secret if none provided
        if ($webhookSecret === null) {
            $webhookSecret = bin2hex(random_bytes(24)); // 48 characters
        }
        if (! $webhookSecret) {
            throw new RuntimeException('SetWebhookSecret.handle: Failed to generate webhook secret.');
        }

        // Save the webhook secret to the installation
        $installation->update([
            'webhook_secret' => $webhookSecret,
        ]);

        return $webhookSecret;
    }
}
