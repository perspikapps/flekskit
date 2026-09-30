<?php

namespace Perspikapps\KlickNative\Client\Exceptions;

class UpgradeRequiredException extends ApiException
{
    public function storeUrl(): ?string
    {
        return $this->body['error']['store_url'] ?? null;
    }
}
