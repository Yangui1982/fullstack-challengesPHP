<?php

declare(strict_types=1);

use function AtelierPhp\Classroom\bootstrapAdmin;
use function AtelierPhp\Classroom\classStore;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/private/class-store.php';

if ($argc < 2 || $argc > 3) {
    fwrite(STDERR, "Usage  php atelier-php/creer-admin.php identifiant [nom]\n");
    exit(1);
}

try {
    $account = bootstrapAdmin(classStore(), $argv[1], $argv[2] ?? $argv[1]);
    echo "Admin de l’atelier créé\n";
    echo 'Identifiant  ' . $account['user']['username'] . "\n";
    echo 'Mot de passe  ' . $account['password'] . "\n";
    echo "Conserve ces informations pour te connecter à l’espace enseignant.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
