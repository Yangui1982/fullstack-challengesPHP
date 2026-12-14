<?php

declare(strict_types=1);

function runBlackJackTests(array $tests): int
{
    $passed = 0;

    foreach ($tests as [$description, $test]) {
        $bufferLevel = ob_get_level();
        ob_start();

        $errorMessage = null;
        try {
            $success = $test();
        } catch (Throwable $error) {
            $success = false;
            $errorMessage = $error->getMessage();
        }

        $output = '';
        while (ob_get_level() > $bufferLevel && ($buffer = ob_get_clean()) !== false) {
            $output = $buffer . $output;
        }

        if ($success && $output === '') {
            echo "[OK] $description" . PHP_EOL;
            $passed++;
        } else {
            echo "[ECHEC] $description" . PHP_EOL;
            if ($errorMessage !== null) {
                echo "  $errorMessage" . PHP_EOL;
            }
            if ($output !== '') {
                echo "  La fonction doit retourner sa valeur. L’affichage se fait dans l’interface." . PHP_EOL;
            }
        }
    }

    $total = count($tests);
    echo PHP_EOL . "Résultat : $passed/$total tests réussis." . PHP_EOL;
    return $passed === $total ? 0 : 1;
}
