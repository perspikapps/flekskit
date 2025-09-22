<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Footer Pages Controller
 *
 * @package App\Http\Controllers
 * @description Simple controller to handle footer page requests
 */
class FooterPagesController extends Controller
{
    /**
     * List of available footer pages
     *
     * @var array
     */
    protected array $pages = [
        'terms' => 'Terms and Conditions',
        'privacy' => 'Privacy Policy',
        'security' => 'Security Policy',
        'status' => 'Service Status',
        'cookies-settings' => 'Cookie Settings'
    ];

    /**
     * Show a footer page
     *
     * @param string $page
     * @return \Illuminate\View\View
     */
    public function show(string $page)
    {
        try {
            if (!array_key_exists($page, $this->pages)) {
                abort(404);
            }

            $pageFile = base_path("modules/SynoPkgHub/resources/pages/{$page}.md");
            
            if (!file_exists($pageFile)) {
                abort(404, "File not found: {$pageFile}");
            }

            $content = file_get_contents($pageFile);
            
            // Remove frontmatter
            $content = preg_replace('/^---.*?---\s*/s', '', $content);
            
            return view('footer-page', [
                'title' => $this->pages[$page],
                'content' => $content,
                'page' => $page
            ]);
        } catch (\Exception $e) {
            return response("Error: " . $e->getMessage(), 500);
        }
    }
}