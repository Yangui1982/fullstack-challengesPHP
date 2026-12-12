<?php

declare(strict_types=1);

namespace AtelierPhp;

use RuntimeException;

const MAX_SOURCE_BYTES = 64 * 1024;
const MAX_INPUT_BYTES = 8 * 1024;
const MAX_OUTPUT_BYTES = 64 * 1024;
const RUN_TIMEOUT_SECONDS = 5;

function localOrigin(): ?string
{
    $peer = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');

    if (!in_array($peer, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
        || !preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?\z/', $host)) {
        return null;
    }

    $https = in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['1', 'on'], true);
    $host = $https ? preg_replace('/:443$/', '', $host) : preg_replace('/:80$/', '', $host);

    return ($https ? 'https://' : 'http://') . $host;
}

function cliBinary(): ?string
{
    $windows = PHP_OS_FAMILY === 'Windows';
    $binaryName = $windows ? 'php.exe' : 'php';
    $candidates = [getenv('ATELIER_PHP_BINARY')];

    if (in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
        $candidates[] = PHP_BINARY;
    }

    $iniFile = php_ini_loaded_file();
    if ($iniFile !== false) {
        $candidates[] = dirname($iniFile) . DIRECTORY_SEPARATOR . $binaryName;
    }

    $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . $binaryName;
    if ($windows) {
        $candidates[] = dirname(PHP_BINARY, 3) . '/php/php.exe';
        $candidates[] = (getenv('SystemDrive') ?: 'C:') . '/xampp/php/php.exe';
    } else {
        $candidates[] = '/usr/bin/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $candidates[] = '/usr/bin/php';
        $candidates[] = '/usr/local/bin/php';
        $candidates[] = '/opt/lampp/bin/php';
    }

    foreach (explode(PATH_SEPARATOR, getenv('PATH') ?: '') as $directory) {
        $directory = trim($directory, " \t\"");
        if ($directory !== '') {
            $candidates[] = $directory . DIRECTORY_SEPARATOR . $binaryName;
        }
    }

    foreach ($candidates as $candidate) {
        if ($candidate !== false && $candidate !== '') {
            $path = @realpath($candidate);
            if ($path !== false && @is_file($path) && @is_executable($path)) {
                return $path;
            }
        }
    }

    return null;
}

function runnerUnavailableReason(): ?string
{
    if (localOrigin() === null) {
        return 'Ouvre l’atelier sur cette machine avec localhost ou 127.0.0.1 pour exécuter ton code.';
    }

    if (!function_exists('proc_open') || !function_exists('proc_terminate') || cliBinary() === null) {
        return 'Exécution indisponible. Vérifie que PHP en ligne de commande et proc_open sont accessibles au serveur PHP.';
    }

    return null;
}

function exerciseHasDirectory(array $exercise, string $directory): bool
{
    if ($directory === '') {
        return true;
    }

    $prefix = $directory . '/';
    foreach (array_keys($exercise['files'] + $exercise['support']) as $path) {
        if (str_starts_with((string) $path, $prefix)) {
            return true;
        }
    }

    return false;
}

function writeWorkspaceFile(string $workspace, string $file, string $contents): void
{
    $path = $workspace . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
    $directory = dirname($path);

    if ((!is_dir($directory) && !@mkdir($directory, 0700, true))
        || @file_put_contents($path, $contents) !== strlen($contents)) {
        throw new RuntimeException('Impossible d’écrire les fichiers du programme temporaire.');
    }
}

function removeWorkspace(string $directory): void
{
    foreach (@scandir($directory) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if (!is_link($path) && is_dir($path)) {
            removeWorkspace($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($directory);
}

function stopProcess($process, int $pid, bool $ownProcessGroup): void
{
    if ($ownProcessGroup && function_exists('posix_kill')) {
        @posix_kill(-$pid, 9);
    } elseif ($ownProcessGroup || PHP_OS_FAMILY === 'Windows') {
        $windows = PHP_OS_FAMILY === 'Windows';
        $nullDevice = $windows ? 'NUL' : '/dev/null';
        $systemRoot = getenv('SystemRoot') ?: 'C:/Windows';
        $command = $windows
            ? [$systemRoot . '/System32/taskkill.exe', '/F', '/T', '/PID', (string) $pid]
            : ['/bin/kill', '-KILL', '--', (string) -$pid];
        $descriptors = [
            0 => ['file', $nullDevice, 'r'],
            1 => ['file', $nullDevice, 'w'],
            2 => ['file', $nullDevice, 'w'],
        ];
        $stopper = @proc_open($command, $descriptors, $unusedPipes, null, null, ['bypass_shell' => true]);
        if (is_resource($stopper)) {
            proc_close($stopper);
        }
    }

    @proc_terminate($process, 9);
}

function runProcess(array $command, string $workspace, string $input, string $cwd = ''): array
{
    // Files avoid the blocking behaviour of proc_open pipes on Windows.
    $stdin = @tmpfile();
    $transcript = @tmpfile();
    try {
        if ($stdin === false || $transcript === false
            || fwrite($stdin, $input) !== strlen($input) || !rewind($stdin)) {
            throw new RuntimeException('Impossible de préparer les entrées et sorties du terminal.');
        }

        // The name exercise can launch a second PHP process from its tests.
        $ownProcessGroup = PHP_OS_FAMILY === 'Linux' && @is_executable('/usr/bin/setsid');
        if ($ownProcessGroup) {
            array_unshift($command, '/usr/bin/setsid');
        }

        $workingDirectory = $cwd === ''
            ? $workspace
            : $workspace . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cwd);
        $process = @proc_open(
            $command,
            [0 => $stdin, 1 => $transcript, 2 => $transcript],
            $unusedPipes,
            $workingDirectory,
            null,
            ['bypass_shell' => true]
        );
        if ($process === false) {
            throw new RuntimeException('Impossible de lancer PHP en ligne de commande.');
        }

        $deadline = hrtime(true) + RUN_TIMEOUT_SECONDS * 1_000_000_000;
        $timedOut = false;
        $truncated = false;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }

            $timedOut = hrtime(true) >= $deadline;
            $truncated = (fstat($transcript)['size'] ?? 0) > MAX_OUTPUT_BYTES;
            if ($timedOut || $truncated) {
                stopProcess($process, $status['pid'], $ownProcessGroup);
                break;
            }

            usleep(10_000);
        } while (true);

        $closeCode = proc_close($process);
        // PHP 8.0–8.2 can lose the exit code after proc_get_status().
        $exitCode = $status['exitcode'] >= 0 ? $status['exitcode'] : $closeCode;
        rewind($transcript);
        $output = stream_get_contents($transcript, MAX_OUTPUT_BYTES + 1);
        if ($output === false) {
            throw new RuntimeException('Impossible de lire la sortie du terminal.');
        }
        $truncated = $truncated || strlen($output) > MAX_OUTPUT_BYTES;
        $output = str_replace(
            [$workspace . '/', $workspace . '\\', "\r\n"],
            ['', '', "\n"],
            substr($output, 0, MAX_OUTPUT_BYTES)
        );

        return [
            'output' => $output,
            'exitCode' => $timedOut || $truncated || $exitCode < 0 ? null : $exitCode,
            'timedOut' => $timedOut,
            'truncated' => $truncated,
        ];
    } finally {
        if (is_resource($stdin)) {
            fclose($stdin);
        }
        if (is_resource($transcript)) {
            fclose($transcript);
        }
    }
}

function runExercise(string $binary, array $exercise, string $command, array $files, string $input, string $cwd = ''): array
{
    $workspace = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'atelier-php-' . bin2hex(random_bytes(12));
    if (!@mkdir($workspace, 0700)) {
        throw new RuntimeException('Impossible de créer le dossier de travail temporaire.');
    }

    try {
        $arguments = [$binary, '-d', 'display_errors=stderr', '-d', 'log_errors=0', '-d', 'memory_limit=64M'];
        if ($command === 'php --version') {
            $arguments[] = '--version';
            $cwd = '';
        } else {
            foreach ($files + $exercise['support'] as $file => $contents) {
                writeWorkspaceFile($workspace, (string) $file, $contents);
            }

            if ($command === 'php tests.php') {
                writeWorkspaceFile($workspace, 'tests.php', $exercise['tests']);
                $script = 'tests.php';
            } else {
                $script = './' . $exercise['demo']['file'];
            }

            $arguments[] = $cwd === ''
                ? $script
                : $workspace . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $script);
        }

        $result = runProcess($arguments, $workspace, $input, $cwd);
        if ($command === 'php tests.php' && $exercise['testCount'] !== null && in_array($result['exitCode'], [0, 1], true)
            && preg_match_all('/^Résultat : ([0-9]+)/m', $result['output'], $matches)) {
            $passed = (int) end($matches[1]);
            if ($passed <= $exercise['testCount']) {
                $result['summary'] = ['passed' => $passed, 'total' => $exercise['testCount']];
            }
        }

        return $result;
    } finally {
        removeWorkspace($workspace);
    }
}
