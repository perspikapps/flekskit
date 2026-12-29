<?php

use Nwidart\Modules\Facades\Module;

if (! browserReady()) {
    return;
}

it('lists the enabled modules with links large enough to tap', function () {
    $page = visit('/modules')->assertTitleContains('Modules');

    foreach (Module::allEnabled() as $module) {
        $page->assertSee($module->getName())->assertSee($module->getDescription());
    }

    foreach (Module::allDisabled() as $module) {
        $page->assertDontSee($module->getName());
    }

    capture($page, 'core-modules')
        ->assertScript('[...document.querySelectorAll("header a, main a")].every(a => a.getBoundingClientRect().height >= 44)');
});

it('stays readable in dark mode', function () {
    capture(visit('/modules')->inDarkMode(), 'core-modules-dark')->assertNoAccessibilityIssues();
});

it('leads from the landing page to a module', function () {
    visit('/')
        ->click('Modules')
        ->assertPathIs('/modules')
        ->click('Open')
        ->assertPathIs(parse_url(route(Module::getHighestPriorityModule().'.welcome'), PHP_URL_PATH));
});
