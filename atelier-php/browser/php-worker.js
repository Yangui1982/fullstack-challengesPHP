import { PHP, loadPHPRuntime, setPhpIniEntries } from '@php-wasm/universal';
import { createSpawnHandler } from '@php-wasm/util';
import { getPHPLoaderModule } from '@php-wasm/web-8-4';

const workspace = '/atelier-exercice';
const launcher = '/atelier-lancement.php';
const stdinPath = '/atelier-stdin';
const maximumSourceBytes = 64 * 1024;
const maximumInputBytes = 8 * 1024;
const maximumOutputBytes = 64 * 1024;
const encoder = new TextEncoder();
const interactiveStdin = `
namespace Atelier\\Runtime;

final class TerminalInputStream
{
    public $context;
    private string $buffer = '';
    private bool $eof = false;

    public function stream_open(): bool
    {
        return true;
    }

    public function stream_read(int $count): string
    {
        if ($this->buffer === '' && !$this->eof) {
            flush();
            $this->buffer = post_message_to_js('atelier-stdin');
            $this->eof = $this->buffer === '';
        }

        $chunk = substr($this->buffer, 0, $count);
        $this->buffer = substr($this->buffer, $count);
        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->eof && $this->buffer === '';
    }

    public function stream_stat(): array
    {
        return [];
    }
}

stream_wrapper_register('atelier-terminal', TerminalInputStream::class);
defined('STDIN') || define('STDIN', fopen('atelier-terminal://stdin', 'rb'));
`;

function phpString(value) {
    return "'" + value.replaceAll('\\', '\\\\').replaceAll("'", "\\'") + "'";
}

function exercisePath(filename) {
    if (typeof filename !== 'string' || filename.includes('\\') || filename.includes('\0')
        || filename.split('/').some((part) => part === '' || part === '.' || part === '..')) {
        throw new Error('Un chemin de fichier de cet exercice est invalide.');
    }

    return workspace + '/' + filename;
}

function populateFiles(php, files) {
    php.mkdirTree(workspace);
    for (const [filename, source] of Object.entries(files)) {
        const path = exercisePath(filename);
        php.mkdirTree(path.slice(0, path.lastIndexOf('/')));
        php.writeFile(path, source);
    }
}

async function createPhp(loader, interactive = false) {
    const php = new PHP(await loadPHPRuntime(loader));
    await setPhpIniEntries(php, {
        memory_limit: '64M',
        display_errors: 'stderr',
        html_errors: 0,
        log_errors: 0,
        allow_url_fopen: 0,
        allow_url_include: 0,
        ...(interactive ? { output_buffering: 0, implicit_flush: 1 } : {}),
    });
    return php;
}

async function capture(php, onOutput = null) {
    const response = await php.runStream({ scriptPath: launcher });
    const output = { stdout: '', stderr: '' };
    let remaining = maximumOutputBytes;
    let truncated = false;
    let reachedLimit;
    const overflow = new Promise((resolve) => { reachedLimit = resolve; });

    function append(text, key) {
        if (text === '') return;
        if (onOutput) onOutput(text);
        else output[key] += text;
    }

    async function read(stream, key) {
        const reader = stream.getReader();
        const decoder = new TextDecoder();
        try {
            for (;;) {
                const { done, value } = await reader.read();
                if (done || truncated) break;
                const available = value.subarray(0, remaining);
                append(decoder.decode(available, { stream: true }), key);
                remaining -= available.length;
                if (available.length < value.length) {
                    append(decoder.decode(), key);
                    truncated = true;
                    reachedLimit({ ...output, exitCode: null, truncated: true });
                    return;
                }
            }
            if (!truncated) append(decoder.decode(), key);
        } finally {
            reader.releaseLock();
        }
    }

    const complete = Promise.all([
        read(response.stdout, 'stdout'),
        read(response.stderr, 'stderr'),
        response.exitCode,
    ]).then(([, , exitCode]) => ({ ...output, exitCode, truncated: false }));
    return Promise.race([complete, overflow]);
}

function launcherCode(filename, cwd, interactive = false) {
    const workingDirectory = cwd === '' ? workspace : exercisePath(cwd);
    return '<?php\n'
        + (interactive ? interactiveStdin : "defined('STDIN') || define('STDIN', fopen(" + phpString(stdinPath) + ", 'rb'));\n")
        + 'chdir(' + phpString(workingDirectory) + ');\n'
        + "defined('STDOUT') || define('STDOUT', fopen('php://stdout', 'wb'));\n"
        + "defined('STDERR') || define('STDERR', fopen('php://stderr', 'wb'));\n"
        + 'require ' + phpString(exercisePath(filename)) + ';\n';
}

function executeFile(php, filename, input, cwd = '') {
    php.writeFile(stdinPath, input);
    php.writeFile(launcher, launcherCode(filename, cwd));
    return capture(php);
}

function terminalOutput(text) {
    return text.replaceAll(workspace + '/', '').replaceAll('\r\n', '\n');
}

async function executeInteractiveFile(php, filename, cwd) {
    let pendingInput = null;
    let remaining = maximumInputBytes;
    let eof = false;
    let overflow = false;

    function onInput({ data }) {
        if (data?.type !== 'input' || pendingInput === null) return;
        const { line } = data;
        if (line !== null && (typeof line !== 'string' || /[\r\n]/.test(line))) return;
        let value = line === null ? '' : line + '\n';
        const size = encoder.encode(value).length;
        if (size > remaining) {
            overflow = true;
            value = '';
        }
        remaining -= Math.min(size, remaining);
        eof = value === '';
        const resolve = pendingInput;
        pendingInput = null;
        resolve(value);
    }

    const unsubscribe = php.onMessage(async (message) => {
        if (message !== 'atelier-stdin' || eof) return '';

        // Give the output readers a turn to forward prompts before asking for input.
        await new Promise((resolve) => setTimeout(resolve, 0));
        return new Promise((resolve) => {
            pendingInput = resolve;
            self.postMessage({ type: 'input' });
        });
    });
    self.addEventListener('message', onInput);
    php.writeFile(launcher, launcherCode(filename, cwd, true));

    try {
        const result = await capture(php, (text) => self.postMessage({ type: 'output', text: terminalOutput(text) }));
        if (overflow) throw new Error('La saisie du programme dépasse 8 Kio.');
        return { output: '', exitCode: result.exitCode, timedOut: false, truncated: result.truncated };
    } finally {
        self.removeEventListener('message', onInput);
        await unsubscribe();
    }
}

async function readChildInput(api) {
    const decoder = new TextDecoder();
    let input = '';
    let remaining = maximumInputBytes;
    api.on('stdin', (bytes) => {
        const value = typeof bytes === 'string' ? encoder.encode(bytes) : bytes;
        const chunk = value.subarray(0, remaining);
        input += decoder.decode(chunk, { stream: true });
        remaining -= chunk.length;
    });
    await new Promise((resolve) => api.childProcess.stdin.on('finish', resolve));
    return input + decoder.decode();
}

async function enableInterfaceProcess(parent, child, inputFiles) {
    populateFiles(child, inputFiles);
    const filename = 'lib/interface.php';
    await parent.setSpawnHandler(createSpawnHandler(async (args, api) => {
        const input = await readChildInput(api);
        // The exercise's tests start exactly this PHP script. No host command can run.
        if (args.length !== 2 || args[0] !== 'php' || args[1] !== exercisePath(filename)) {
            api.stderr('Cette commande est indisponible dans le navigateur.\n');
            api.exit(126);
            return;
        }

        const result = await executeFile(child, filename, input);
        api.stdout(result.stdout);
        api.stderr(result.stderr);
        api.exit(result.exitCode ?? 1);
    }));
}

function testSummary(result, testCount) {
    if (!Number.isInteger(testCount) || ![0, 1].includes(result.exitCode)) return undefined;
    const matches = [...result.output.matchAll(/^Résultat : (\d+)/gm)];
    const passed = Number(matches.at(-1)?.[1]);
    return Number.isInteger(passed) && passed <= testCount ? { passed, total: testCount } : undefined;
}

async function execute({ exercise, command, files, input = '', cwd = '', interactive = false }) {
    const tests = command === 'php tests.php';
    const version = command === 'php --version';
    if (!tests && !version && (!exercise.demo || command !== 'php ' + exercise.demo.file)) {
        throw new Error('Commande indisponible pour cet exercice.');
    }
    if (interactive && (tests || version || !exercise.demo?.interactive)) {
        throw new Error('Ce programme ne demande pas de saisie interactive.');
    }

    for (const [filename, source] of Object.entries(files)) {
        if (typeof source !== 'string' || encoder.encode(source).length > maximumSourceBytes) {
            throw new Error('Fichier trop volumineux (' + filename + ').');
        }
    }
    if (typeof input !== 'string' || encoder.encode(input).length > maximumInputBytes) {
        throw new Error('La saisie du programme dépasse 8 Kio.');
    }

    const programFiles = { ...exercise.support, ...files };
    if (typeof cwd !== 'string'
        || (cwd !== '' && !Object.keys(programFiles).some((file) => file.startsWith(cwd + '/')))) {
        throw new Error('Ce dossier ne fait pas partie de l’exercice.');
    }

    const loader = await getPHPLoaderModule();
    const php = await createPhp(loader, interactive);
    if (!version) populateFiles(php, programFiles);
    if (tests && ['nom', 'tri-classe'].includes(exercise.id)) {
        await enableInterfaceProcess(php, await createPhp(loader), programFiles);
    }

    self.postMessage({ type: 'ready' });
    if (interactive) {
        return executeInteractiveFile(php, exercise.demo.file, cwd);
    }
    if (version) {
        php.writeFile(launcher, '<?php echo "PHP ", PHP_VERSION, " (WebAssembly)\\n";');
    }
    if (tests) {
        php.writeFile(exercisePath('tests.php'), exercise.tests);
    }
    const result = version
        ? await capture(php)
        : await executeFile(php, tests ? 'tests.php' : exercise.demo.file, exercise.demo?.interactive && !tests ? input : '', cwd);
    const output = terminalOutput(result.stdout + result.stderr);
    const report = { output, exitCode: result.exitCode, timedOut: false, truncated: result.truncated };
    if (tests) {
        const summary = testSummary(report, exercise.testCount);
        if (summary) report.summary = summary;
    }
    return report;
}

self.addEventListener('message', async ({ data }) => {
    try {
        self.postMessage(await execute(data));
    } catch (error) {
        self.postMessage({ error: error instanceof Error ? error.message : 'L’exécution de PHP a été interrompue.' });
    } finally {
        self.close();
    }
}, { once: true });
