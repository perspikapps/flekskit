<?php

namespace Modules\Kontext\Runtime\Docker;

use Modules\Kontext\Contracts\ImageBuilder;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Runtime\Data\BuildSpec;

/**
 * Builds images on a Docker daemon from a tar context and pushes them when a
 * registry target is given.
 */
class DockerImageBuilder implements ImageBuilder
{
    public function __construct(protected DockerClient $client) {}

    public function build(BuildSpec $spec, callable $log): string
    {
        if ($spec->contextPath === null) {
            throw new DeploymentException('Docker builds need a local build context.');
        }

        $log("Building {$spec->tag}");

        foreach (DockerClient::streamLines($this->client->build($spec->contextPath, $spec->dockerfile, $spec->tag)) as $line) {
            $log($line);
        }

        if ($spec->push) {
            $log("Pushing {$spec->tag}");

            foreach (DockerClient::streamLines($this->client->push($spec->tag, $spec->push->dockerAuthHeader())) as $line) {
                $log($line);
            }
        }

        return $spec->tag;
    }
}
