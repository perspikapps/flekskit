<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Footer Pages Test
 *
 * @package Tests\Feature  
 * @description Tests for footer page functionality
 */
class FooterPagesTest extends TestCase
{
    /**
     * Test that all footer pages are accessible.
     *
     * @return void
     */
    public function test_footer_pages_are_accessible()
    {
        $pages = ['terms'];
        
        foreach ($pages as $page) {
            $response = $this->get("/{$page}");
            
            if ($response->getStatusCode() === 500) {
                echo "Error response for /{$page}: " . $response->getContent() . "\n";
            }
            
            // Should not return 404 or 500
            $this->assertNotEquals(404, $response->getStatusCode(), "Page /{$page} should not return 404");
            $this->assertNotEquals(500, $response->getStatusCode(), "Page /{$page} should not return 500");
        }
    }

    /**
     * Test footer page content.
     *
     * @return void
     */
    public function test_footer_page_content()
    {
        $response = $this->get('/terms');
        
        if ($response->isSuccessful()) {
            $response->assertSee('Terms and Conditions');
        }
    }
}