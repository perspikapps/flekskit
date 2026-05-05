<?php

use Illuminate\Database\Eloquent\Relations\HasMany;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

it('exposes the targets relationship alias', function () {
    expect((new GithubApp)->targets())->toBeInstanceOf(HasMany::class);
});
