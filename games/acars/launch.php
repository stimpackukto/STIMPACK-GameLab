<?php
declare(strict_types=1);
// Stable outer page outside the ACARS play service worker scope.
$acarsExplicitLaunch = true;
require dirname(__DIR__, 2) . '/game-launch.php';
