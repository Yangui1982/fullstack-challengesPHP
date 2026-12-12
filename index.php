<?php

declare(strict_types=1);

if (($_SERVER['PATH_INFO'] ?? '') !== '') {
    http_response_code(404);
    exit;
}

header('Location: ./atelier-php/', true, 302);
exit;
