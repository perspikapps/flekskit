<?php

namespace Modules\Reflekt\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Reflekt\Models\Synonym;
use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Session;
use Illuminate\Support\Facades\DB;

class ReflektDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            SynonymSeeder::class,
            SampleTasksSeeder::class,
        ]);
    }
}

class SynonymSeeder extends Seeder
{
    /**
     * Seed common synonyms for task matching.
     */
    public function run(): void
    {
        $synonyms = [
            // Verb synonyms
            ['term' => 'Implement', 'synonym' => 'Build', 'type' => 'verb'],
            ['term' => 'Implement', 'synonym' => 'Develop', 'type' => 'verb'],
            ['term' => 'Implement', 'synonym' => 'Create', 'type' => 'verb'],
            ['term' => 'Design', 'synonym' => 'Plan', 'type' => 'verb'],
            ['term' => 'Design', 'synonym' => 'Architect', 'type' => 'verb'],
            ['term' => 'Configure', 'synonym' => 'Setup', 'type' => 'verb'],
            ['term' => 'Configure', 'synonym' => 'Install', 'type' => 'verb'],
            ['term' => 'Test', 'synonym' => 'Validate', 'type' => 'verb'],
            ['term' => 'Test', 'synonym' => 'Verify', 'type' => 'verb'],
            ['term' => 'Deploy', 'synonym' => 'Release', 'type' => 'verb'],
            ['term' => 'Deploy', 'synonym' => 'Publish', 'type' => 'verb'],
            ['term' => 'Document', 'synonym' => 'Write', 'type' => 'verb'],
            ['term' => 'Optimize', 'synonym' => 'Improve', 'type' => 'verb'],
            ['term' => 'Optimize', 'synonym' => 'Enhance', 'type' => 'verb'],
            ['term' => 'Refactor', 'synonym' => 'Restructure', 'type' => 'verb'],
            ['term' => 'Fix', 'synonym' => 'Resolve', 'type' => 'verb'],
            ['term' => 'Fix', 'synonym' => 'Repair', 'type' => 'verb'],
            
            // Outcome synonyms
            ['term' => 'authentication system', 'synonym' => 'login mechanism', 'type' => 'outcome'],
            ['term' => 'authentication system', 'synonym' => 'identity verification', 'type' => 'outcome'],
            ['term' => 'database schema', 'synonym' => 'data model', 'type' => 'outcome'],
            ['term' => 'database schema', 'synonym' => 'database structure', 'type' => 'outcome'],
            ['term' => 'API documentation', 'synonym' => 'API reference', 'type' => 'outcome'],
            ['term' => 'API documentation', 'synonym' => 'API guide', 'type' => 'outcome'],
            ['term' => 'testing suite', 'synonym' => 'test framework', 'type' => 'outcome'],
            ['term' => 'testing suite', 'synonym' => 'automated tests', 'type' => 'outcome'],
            ['term' => 'user interface', 'synonym' => 'UI', 'type' => 'outcome'],
            ['term' => 'user interface', 'synonym' => 'frontend', 'type' => 'outcome'],
            
            // Objective synonyms
            ['term' => 'secure access', 'synonym' => 'protect resources', 'type' => 'objective'],
            ['term' => 'secure access', 'synonym' => 'control authorization', 'type' => 'objective'],
            ['term' => 'improve performance', 'synonym' => 'enhance speed', 'type' => 'objective'],
            ['term' => 'improve performance', 'synonym' => 'optimize efficiency', 'type' => 'objective'],
            ['term' => 'ensure reliability', 'synonym' => 'guarantee stability', 'type' => 'objective'],
            ['term' => 'ensure reliability', 'synonym' => 'improve robustness', 'type' => 'objective'],
            ['term' => 'facilitate integration', 'synonym' => 'enable connectivity', 'type' => 'objective'],
            ['term' => 'facilitate integration', 'synonym' => 'support interoperability', 'type' => 'objective'],
        ];

        foreach ($synonyms as $synonym) {
            Synonym::updateOrCreate(
                [
                    'term' => $synonym['term'],
                    'synonym' => $synonym['synonym'],
                    'type' => $synonym['type'],
                ],
                ['is_active' => true]
            );
        }
    }
}

class SampleTasksSeeder extends Seeder
{
    /**
     * Seed sample tasks with various convergence levels.
     */
    public function run(): void
    {
        // Create a demo session
        $session = Session::create([
            'session_identifier' => 'demo_session_' . time(),
            'root_objective' => 'Build a comprehensive web application',
            'status' => 'committed',
            'committed_at' => now(),
        ]);

        // Create high-convergence selected tasks
        $highConvergenceTasks = [
            [
                'title' => 'Implement user authentication system to secure application access',
                'verb' => 'Implement',
                'outcome' => 'user authentication system',
                'objective' => 'secure application access',
                'context' => "This task involves creating a robust authentication mechanism for the application.\nIt includes user registration, login, password reset, and session management.\nSuccess is measured by secure credential handling and proper access control.\nThe system must support multiple authentication providers and token-based auth.",
                'link_convergence_count' => 47,
            ],
            [
                'title' => 'Design database schema to enable efficient data persistence',
                'verb' => 'Design',
                'outcome' => 'database schema',
                'objective' => 'enable efficient data persistence',
                'context' => "Create a normalized database structure that supports all application entities.\nDefine tables, relationships, indexes, and constraints for optimal performance.\nSuccess is measured by query efficiency and data integrity maintenance.\nThe schema must be scalable and support future feature additions.",
                'link_convergence_count' => 35,
            ],
            [
                'title' => 'Create API documentation to facilitate third-party integration',
                'verb' => 'Create',
                'outcome' => 'API documentation',
                'objective' => 'facilitate third-party integration',
                'context' => "Develop comprehensive API reference documentation for all endpoints.\nInclude request/response examples, authentication requirements, and error codes.\nSuccess is measured by developer adoption and reduced support inquiries.\nDocumentation must be auto-generated from code where possible.",
                'link_convergence_count' => 28,
            ],
        ];

        foreach ($highConvergenceTasks as $taskData) {
            Task::create(array_merge($taskData, [
                'status' => Task::STATUS_SELECTED,
                'last_linked_at' => now()->subDays(rand(1, 30)),
                'session_id' => null, // Selected tasks are session-independent
            ]));
        }

        // Create medium-convergence tasks
        $mediumConvergenceTasks = [
            [
                'title' => 'Build automated testing suite to ensure code reliability',
                'verb' => 'Build',
                'outcome' => 'automated testing suite',
                'objective' => 'ensure code reliability',
                'context' => "Establish a comprehensive test framework covering unit, integration, and e2e tests.\nInclude CI/CD integration for automatic test execution on commits.\nSuccess is measured by code coverage percentage and bug detection rate.\nTests must be maintainable and run quickly to support rapid development.",
                'link_convergence_count' => 15,
            ],
            [
                'title' => 'Configure deployment pipeline to streamline release process',
                'verb' => 'Configure',
                'outcome' => 'deployment pipeline',
                'objective' => 'streamline release process',
                'context' => "Set up automated deployment workflow from development to production.\nInclude staging environments, rollback capabilities, and health checks.\nSuccess is measured by deployment frequency and time to production.\nPipeline must support blue-green deployments and feature flags.",
                'link_convergence_count' => 12,
            ],
        ];

        foreach ($mediumConvergenceTasks as $taskData) {
            Task::create(array_merge($taskData, [
                'status' => Task::STATUS_SELECTED,
                'last_linked_at' => now()->subDays(rand(5, 60)),
                'session_id' => null,
            ]));
        }

        // Create low-convergence tasks
        $lowConvergenceTasks = [
            [
                'title' => 'Optimize image loading to improve page performance',
                'verb' => 'Optimize',
                'outcome' => 'image loading',
                'objective' => 'improve page performance',
                'context' => "Implement lazy loading, responsive images, and modern formats (WebP, AVIF).\nAdd image compression and CDN integration for faster delivery.\nSuccess is measured by page load time and Core Web Vitals scores.\nOptimization must maintain visual quality while reducing bandwidth.",
                'link_convergence_count' => 3,
            ],
            [
                'title' => 'Document deployment procedures to standardize operations',
                'verb' => 'Document',
                'outcome' => 'deployment procedures',
                'objective' => 'standardize operations',
                'context' => "Create step-by-step guides for all deployment scenarios.\nInclude troubleshooting steps, rollback procedures, and emergency contacts.\nSuccess is measured by reduced deployment errors and faster onboarding.\nDocumentation must be version-controlled and regularly updated.",
                'link_convergence_count' => 1,
            ],
        ];

        foreach ($lowConvergenceTasks as $taskData) {
            Task::create(array_merge($taskData, [
                'status' => Task::STATUS_SELECTED,
                'last_linked_at' => now()->subDays(rand(30, 90)),
                'session_id' => null,
            ]));
        }
    }
}
