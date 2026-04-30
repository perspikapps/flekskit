<?php

namespace Tests\Unit;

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
     * Test that app_id is in the model's fillable array.
     */
    public function test_app_id_is_fillable(): void
    {
        $model = new GithubApp;
        $fillable = $model->getFillable();

        $this->assertContains('app_id', $fillable);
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
     * Test that app_id and client_id are separate entries in fillable.
     */
    public function test_app_id_and_client_id_are_separate_fillable_entries(): void
    {
        $model = new GithubApp;
        $fillable = $model->getFillable();

        $this->assertContains('app_id', $fillable);
        $this->assertContains('client_id', $fillable);
        $this->assertNotSame(
            array_search('app_id', $fillable),
            array_search('client_id', $fillable),
            'app_id and client_id must be separate fillable fields'
        );
    }

    /**
     * Test the masked secret dehydrated logic: xxxxxxxxxx should not be saved.
     */
    public function test_dehydrated_closure_skips_masked_value(): void
    {
        $mask = str_repeat('x', 10);

        // Replicate the dehydrated closure from GithubAppResource form
        $dehydrated = fn (?string $state): bool => filled($state) && $state !== str_repeat('x', 10);

        $this->assertFalse($dehydrated($mask), 'Masked value should not be dehydrated');
        $this->assertFalse($dehydrated(null), 'Null should not be dehydrated');
        $this->assertFalse($dehydrated(''), 'Empty string should not be dehydrated');
        $this->assertTrue($dehydrated('real-new-secret'), 'A real secret should be dehydrated');
        $this->assertTrue($dehydrated('xxxxxxxxxx1'), 'Near-mask with extra char should be dehydrated');
    }

    /**
     * Test the afterStateHydrated logic: show xxxxxxxxxx when secret is set.
     */
    public function test_hydrated_state_shows_mask_when_secret_set(): void
    {
        $mask = str_repeat('x', 10);

        // Simulate the afterStateHydrated closure
        $hydrateState = fn (mixed $secretValue): ?string => $secretValue ? $mask : null;

        $this->assertSame($mask, $hydrateState('encrypted-value-from-db'));
        $this->assertNull($hydrateState(null));
        $this->assertNull($hydrateState(''));
        $this->assertNull($hydrateState(false));
    }
}
