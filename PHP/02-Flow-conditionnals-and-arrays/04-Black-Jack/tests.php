<?php

declare(strict_types=1);

require_once __DIR__ . '/spec/test_runner.php';

$drawTests = require __DIR__ . '/spec/black_jack_spec.php';
$dealerTests = require __DIR__ . '/spec/croupier_spec.php';

exit(runBlackJackTests([...$drawTests, ...$dealerTests]));
