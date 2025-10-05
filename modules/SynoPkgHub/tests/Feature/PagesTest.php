<?php

namespace Modules\SynoPkgHub\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\SynoPkgHubPages;
use Tests\TestCase;

/**
 * SynoPkgHub Pages Tests
 *
 * Tests for the SynoPkgHub pages functionality including:
 * - Page discovery and loading
 * - Route accessibility
 * - Markdown rendering
 *
 * @description Feature tests for SynoPkgHub pages functionality
 * @group synopkghub
 * @group pages
 */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that all footer pages exist and can be discovered.
     *
     * @return void
     */
    public function test_all_footer_pages_exist(): void
    {
        $expectedPages = [
            'terms' => 'Terms and Conditions',
            'privacy' => 'Privacy Policy',
            'security' => 'Security Policy',
            'status' => 'System Status',
            'cookies-settings' => 'Cookie Policy',
        ];

        $pages = SynoPkgHubPages::all();

        $this->assertCount(count($expectedPages), $pages);

        foreach ($expectedPages as $slug => $title) {
            $page = SynoPkgHubPages::find($slug);
            $this->assertNotNull($page, "Page '{$slug}' should exist");
            $this->assertEquals($title, $page->title);
            $this->assertNotEmpty($page->content);
        }
    }

    /**
     * Test that pages are accessible via their routes.
     *
     * @return void
     */
    public function test_pages_are_accessible_via_routes(): void
    {
        $pages = ['terms', 'privacy', 'security', 'status', 'cookies-settings'];

        foreach ($pages as $page) {
            $response = $this->get(route('synopkghub.pages', ['page' => $page]));
            $response->assertStatus(200);
        }
    }

    /**
     * Test that non-existent pages return 404.
     *
     * @return void
     */
    public function test_non_existent_page_returns_404(): void
    {
        $response = $this->get(route('synopkghub.pages', ['page' => 'non-existent']));
        $response->assertStatus(404);
    }

    /**
     * Test that pages starting with underscore are not accessible.
     *
     * @return void
     */
    public function test_pages_starting_with_underscore_return_404(): void
    {
        $response = $this->get(route('synopkghub.pages', ['page' => '_hidden']));
        $response->assertStatus(404);
    }

    /**
     * Test that page content is rendered correctly.
     *
     * @return void
     */
    public function test_page_content_is_rendered(): void
    {
        $response = $this->get(route('synopkghub.pages', ['page' => 'terms']));
        
        $response->assertStatus(200);
        $response->assertSee('Terms and Conditions');
        $response->assertSee('Introduction');
    }

    /**
     * Test that the Orbital path is correctly configured.
     *
     * @return void
     */
    public function test_orbital_path_is_configured(): void
    {
        $path = SynoPkgHubPages::getOrbitalPath();
        
        $this->assertStringContainsString('modules/SynoPkgHub/resources/pages', $path);
        $this->assertTrue(file_exists($path), "Orbital path should exist: {$path}");
    }

    /**
     * Test that route names are correctly formatted.
     *
     * @return void
     */
    public function test_route_names_are_correct(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('synopkghub.pages'),
            'Route synopkghub.pages should be registered'
        );

        $url = route('synopkghub.pages', ['page' => 'terms']);
        $this->assertStringContainsString('synopkghub/terms', $url);
    }
}
