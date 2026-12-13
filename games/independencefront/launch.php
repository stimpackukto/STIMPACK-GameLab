<?php
declare(strict_types=1);
// GameLab shell outside the game service-worker scope.
$independenceFrontExplicitLaunch = true;
require dirname(__DIR__, 2) . '/game-launch.php';
