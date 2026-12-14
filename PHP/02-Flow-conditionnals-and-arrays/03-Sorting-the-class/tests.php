<?php

declare(strict_types=1);

$runSpec = static fn (string $file): array => require __DIR__ . '/spec/' . $file;

echo "TESTS — TRI DES NOMS\n\n";
[$sortPassed, $sortTotal] = $runSpec('class_sort_spec.php');

echo "\nTESTS — INTERFACE\n\n";
[$interfacePassed, $interfaceTotal] = $runSpec('interface_spec.php');

$passed = $sortPassed + $interfacePassed;
$total = $sortTotal + $interfaceTotal;

echo "\nRésultat : $passed/$total tests réussis.\n";
exit($passed === $total ? 0 : 1);
