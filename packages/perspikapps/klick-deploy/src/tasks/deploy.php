<?php

namespace Deployer;

// -----------------------------------------------------------------------------
// @file deploy.php
// @desc Loads all deploy-lifecycle deployment tasks for klick-deploy package.
// -----------------------------------------------------------------------------

// Load deploy-lifecycle deployment tasks.
require_once __DIR__.'/deploy/deploy_plan_verify.php'; // Verifies the deploy execution plan hash before locking.
require_once __DIR__.'/deploy/deploy_url.php';         // Reports the final deployed URL for CI to pick up.
