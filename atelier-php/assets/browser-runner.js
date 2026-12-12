(function () {
    'use strict';

    const executionLimit = 5000;
    const loadLimit = 40000;
    const outputLimit = 65536;

    function timeoutResult() {
        return { output: '', exitCode: null, timedOut: true, truncated: false };
    }

    function readResult(result) {
        if (typeof result?.error === 'string') {
            throw new Error(result.error);
        }
        if (typeof result?.output !== 'string'
            || !(result.exitCode === null || Number.isInteger(result.exitCode))) {
            throw new Error('Le moteur a renvoyé un résultat illisible.');
        }

        const { summary } = result;
        const validSummary = Number.isInteger(summary?.passed) && Number.isInteger(summary?.total)
            && summary.passed >= 0 && summary.passed <= summary.total;
        return {
            output: result.output.slice(0, outputLimit),
            exitCode: result.exitCode,
            timedOut: Boolean(result.timedOut),
            truncated: Boolean(result.truncated) || result.output.length > outputLimit,
            summary: validSummary ? { passed: summary.passed, total: summary.total } : undefined,
        };
    }

    function startPhp(request, interactive) {
        let worker;
        let timer;
        let started = false;
        let finished = false;
        let waiting = false;
        let outputLength = 0;
        let remaining = executionLimit;
        let resumedAt = 0;
        let resolveResult;
        let rejectResult;
        const result = new Promise((resolve, reject) => {
            resolveResult = resolve;
            rejectResult = reject;
        });

        function settle(value) {
            if (finished) return;
            finished = true;
            window.clearTimeout(timer);
            worker?.terminate();
            if (value instanceof Error) {
                rejectResult(value);
            } else {
                resolveResult(value);
            }
        }

        function resumeExecution() {
            resumedAt = performance.now();
            timer = window.setTimeout(() => settle(timeoutResult()), remaining);
        }

        function receive({ data }) {
            if (finished) return;

            try {
                if (data?.type === 'ready') {
                    if (!started) {
                        started = true;
                        window.clearTimeout(timer);
                        resumeExecution();
                    }
                } else if (interactive && data?.type === 'output' && typeof data.text === 'string') {
                    const text = data.text.slice(0, outputLimit - outputLength);
                    outputLength += text.length;
                    if (text) interactive.onOutput(text);
                    if (text.length < data.text.length) {
                        settle({ output: '', exitCode: null, timedOut: false, truncated: true });
                    }
                } else if (interactive && data?.type === 'input' && started) {
                    if (!waiting) {
                        waiting = true;
                        window.clearTimeout(timer);
                        remaining = Math.max(0, remaining - (performance.now() - resumedAt));
                        interactive.onInput();
                    }
                } else {
                    settle(readResult(data));
                }
            } catch (error) {
                settle(error instanceof Error ? error : new Error('Une erreur a interrompu le programme PHP.'));
            }
        }

        try {
            worker = new Worker('php-worker.php', { type: 'module', credentials: 'omit' });
            timer = window.setTimeout(() => {
                settle(new Error('Le chargement de PHP prend trop de temps. Vérifie ta connexion et réessaie.'));
            }, loadLimit);
            worker.addEventListener('message', receive);
            worker.addEventListener('error', () => {
                settle(new Error('Le navigateur n’a pas pu exécuter le programme PHP.'));
            });
            worker.addEventListener('messageerror', () => {
                settle(new Error('Le moteur PHP a renvoyé un message illisible.'));
            });
            worker.postMessage(interactive ? { ...request, interactive: true } : request);
        } catch {
            settle(new Error('Le navigateur n’a pas pu démarrer le moteur PHP.'));
        }

        return {
            result,
            sendLine(line) {
                if (finished || !waiting || (line !== null && typeof line !== 'string')) return false;
                waiting = false;
                resumeExecution();
                try {
                    worker.postMessage({ type: 'input', line });
                    return true;
                } catch {
                    settle(new Error('Le moteur PHP n’a pas reçu la saisie.'));
                    return false;
                }
            },
            stop() {
                settle({ output: '', exitCode: null, timedOut: false, truncated: false, interrupted: true });
            },
        };
    }

    function runJavaScript(request) {
        return new Promise((resolve, reject) => {
            const frame = document.createElement('iframe');
            frame.hidden = true;
            frame.title = 'Exécution JavaScript';
            frame.setAttribute('sandbox', 'allow-scripts');
            frame.src = 'javascript-sandbox.html';

            const { port1, port2 } = new MessageChannel();
            let timer = window.setTimeout(() => {
                cleanup();
                reject(new Error('Le navigateur n’a pas pu charger l’espace d’exécution JavaScript.'));
            }, loadLimit);

            function cleanup() {
                window.clearTimeout(timer);
                port1.close();
                port2.close();
                frame.remove();
            }

            port1.onmessage = ({ data }) => {
                cleanup();
                try {
                    resolve(readResult(data));
                } catch (error) {
                    reject(error);
                }
            };
            frame.addEventListener('load', () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(() => {
                    cleanup();
                    resolve(timeoutResult());
                }, executionLimit + 1000);
                frame.contentWindow.postMessage({ kind: 'atelier-javascript', ...request }, '*', [port2]);
            }, { once: true });
            document.body.append(frame);
        });
    }

    window.atelierBrowserRun = function (request) {
        return request.exercise.language === 'javascript' ? runJavaScript(request) : startPhp(request).result;
    };

    window.atelierBrowserInteractive = function (request, handlers) {
        return startPhp(request, handlers);
    };
})();
