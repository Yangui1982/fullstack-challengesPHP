<?php

declare(strict_types=1);

// Exécute l'interface PHP en simulant les saisies de l'utilisateur.
// Un délai maximal empêche une boucle infinie de bloquer les tests.
function executer_interface(string $saisie): array
{
    $commande = [PHP_BINARY ?: 'php', dirname(__DIR__) . '/lib/interface.php'];

    // Dans le navigateur, le worker exécute ce script avec des pipes et limite sa durée.
    if (function_exists('post_message_to_js')) {
        $processus = proc_open($commande, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($processus)) {
            throw new RuntimeException("Impossible de lancer l'interface.");
        }

        fwrite($pipes[0], $saisie);
        fclose($pipes[0]);
        $texte = stream_get_contents($pipes[1], 65536);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2], 4096);
        fclose($pipes[2]);
        $code = proc_close($processus);

        return [$code === 0, $texte, $code === 0 ? '' : 'Code de sortie ' . $code . ' : ' . trim($stderr)];
    }

    // Les fichiers temporaires évitent les lectures bloquantes des pipes sur Windows.
    $entree = tmpfile();
    $sortie = tmpfile();
    $erreurs = tmpfile();

    if ($entree === false || $sortie === false || $erreurs === false) {
        throw new RuntimeException("Impossible de créer les flux temporaires.");
    }

    fwrite($entree, str_replace("\n", PHP_EOL, $saisie));
    rewind($entree);

    $processus = proc_open(
        $commande,
        [0 => $entree, 1 => $sortie, 2 => $erreurs],
        $pipes
    );

    if (!is_resource($processus)) {
        fclose($entree);
        fclose($sortie);
        fclose($erreurs);
        throw new RuntimeException("Impossible de lancer l'interface.");
    }

    $limite = microtime(true) + 4;
    $timeout = false;

    do {
        $statut = proc_get_status($processus);
        if (!$statut['running']) {
            break;
        }
        if (microtime(true) >= $limite) {
            $timeout = true;
            proc_terminate($processus, 9);
            break;
        }
        usleep(10000);
    } while (true);

    $code = proc_close($processus);
    if (!$timeout && $statut['exitcode'] !== -1) {
        $code = $statut['exitcode'];
    }

    rewind($sortie);
    rewind($erreurs);
    $texte = stream_get_contents($sortie, 65536);
    $stderr = stream_get_contents($erreurs, 4096);

    fclose($entree);
    fclose($sortie);
    fclose($erreurs);

    if ($timeout) {
        return [false, '', 'Délai dépassé (boucle infinie possible).'];
    }

    if ($code !== 0) {
        return [false, $texte, 'Code de sortie ' . $code . ' : ' . trim($stderr)];
    }

    return [true, $texte, ''];
}

$scenarios = [
    ["Alice\ncharlie\nBob\n\n", '3 students', 'Alice, Bob and charlie'],
    ["Alice\ncharlie\ndaniel\nBob\n", '4 students', 'Alice, Bob, charlie and daniel'],
    ["Alice\n\n", '1 student', 'Alice'],
    ["Bob\nAlice\n\n", '2 students', 'Alice and Bob'],
    ["\n", '0 students', null],
];

$reussis = 0;
$total = 0;

foreach ($scenarios as [$saisie, $nombreAttendu, $listeAttendue]) {
    try {
        [$executionOk, $sortie, $erreur] = executer_interface($saisie);
    } catch (Throwable $exception) {
        $executionOk = false;
        $sortie = '';
        $erreur = $exception->getMessage();
    }

    $verifications = [
        ['Nombre correct : ' . $nombreAttendu,
            $executionOk && preg_match('/\b' . preg_quote($nombreAttendu, '/') . '\b/', $sortie) === 1],
    ];

    if ($listeAttendue !== null) {
        // La liste peut suivre le nombre sur la même ligne ou sur la suivante.
        $verifications[] = [
            'Liste correctement formatée : ' . $listeAttendue,
            $executionOk && preg_match('/(?:^|[:\s])' . preg_quote($listeAttendue, '/') . '\s*$/', $sortie) === 1,
        ];
    } else {
        $verifications[] = [
            'Aucun séparateur ni nom pour la liste vide',
            $executionOk && preg_match('/\b0 students\.?\s*$/', $sortie) === 1,
        ];
    }

    foreach ($verifications as [$description, $ok]) {
        $total++;
        if ($ok) {
            echo "[OK] $description" . PHP_EOL;
            $reussis++;
        } else {
            echo "[ECHEC] $description" . PHP_EOL;
            if (!$executionOk) {
                echo "  $erreur" . PHP_EOL;
            } else {
                echo "  Sortie obtenue : " . trim($sortie) . PHP_EOL;
            }
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo PHP_EOL . "Résultat : $reussis/$total tests réussis." . PHP_EOL;
    exit($reussis === $total ? 0 : 1);
}

return [$reussis, $total];
