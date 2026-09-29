<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\BuildStrategy;

/**
 * Dockerfile layering a repository onto the Kontext runtime image for the
 * node / python build strategies. The bridge in the base image then runs the
 * configured start command.
 */
class GenerateRuntimeDockerfile
{
    public function handle(BuildStrategy $strategy): string
    {
        $image = config('kontext.runtime.images.'.($strategy === BuildStrategy::Node ? 'node' : 'python'));

        $install = $strategy === BuildStrategy::Node
            ? 'RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi && npm run build --if-present'
            : 'RUN if [ -f pyproject.toml ] || [ -f setup.py ]; then uv pip install --system .; elif [ -f requirements.txt ]; then uv pip install --system -r requirements.txt; fi';

        return <<<DOCKERFILE
        FROM {$image}
        USER root
        WORKDIR /app
        COPY --chown=1000:1000 . /app
        {$install}
        USER 1000
        DOCKERFILE;
    }
}
