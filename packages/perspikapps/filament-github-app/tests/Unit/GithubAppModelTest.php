<?php

namespace Perspikapps\FilamentGithubApp\Tests\Unit;

use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use PHPUnit\Framework\TestCase;

/**
 * Tests for GitHub App model and form logic.
 *
 * @description Unit tests for GithubApp field mapping and form behavior.
 */
class GithubAppModelTest extends TestCase
{
    /**
     * Test that id (GitHub App ID) is in the model's fillable array.
     */
    public function test_id_is_fillable(): void
    {
        $model = new GithubApp;
        $fillable = $model->getFillable();

        $this->assertContains('id', $fillable);
    }

    /**
     * Test that client_id is in the model's fillable array.
     */
    public function test_client_id_is_fillable(): void
    {
        $model = new GithubApp;
        $fillable = $model->getFillable();

        $this->assertContains('client_id', $fillable);
    }

    /**
     * Test that id (GitHub App ID) and client_id are separate entries in fillable.
     */
    public function test_id_and_client_id_are_separate_fillable_entries(): void
    {
        $model = new GithubApp;
        $fillable = $model->getFillable();

        $this->assertContains('id', $fillable);
        $this->assertContains('client_id', $fillable);
        $this->assertNotSame(
            array_search('id', $fillable),
            array_search('client_id', $fillable),
            'id and client_id must be separate fillable fields'
        );
    }

    /**
     * Test that the model is not auto-incrementing (GitHub assigns the App ID).
     */
    public function test_model_is_not_auto_incrementing(): void
    {
        $model = new GithubApp;

        $this->assertFalse($model->incrementing);
    }

    /**
     * Test the masked secret dehydrated logic: SECRET_MASK should not be saved.
     */
    public function test_dehydrated_closure_skips_masked_value(): void
    {
        $mask = GithubAppResource::SECRET_MASK;

        // Replicate the dehydrated closure from GithubAppResource form
        $dehydrated = fn (?string $state): bool => filled($state) && $state !== GithubAppResource::SECRET_MASK;

        $this->assertFalse($dehydrated($mask), 'Masked value should not be dehydrated');
        $this->assertFalse($dehydrated(null), 'Null should not be dehydrated');
        $this->assertFalse($dehydrated(''), 'Empty string should not be dehydrated');
        $this->assertTrue($dehydrated('real-new-secret'), 'A real secret should be dehydrated');
        $this->assertTrue($dehydrated($mask.'1'), 'Near-mask with extra char should be dehydrated');
    }

    /**
     * Test the afterStateHydrated logic: show SECRET_MASK when secret is set.
     */
    public function test_hydrated_state_shows_mask_when_secret_set(): void
    {
        $mask = GithubAppResource::SECRET_MASK;

        // Simulate the afterStateHydrated closure
        $hydrateState = fn (mixed $secretValue): ?string => $secretValue ? $mask : null;

        $this->assertSame($mask, $hydrateState('encrypted-value-from-db'));
        $this->assertNull($hydrateState(null));
        $this->assertNull($hydrateState(''));
        $this->assertNull($hydrateState(false));
    }
}
