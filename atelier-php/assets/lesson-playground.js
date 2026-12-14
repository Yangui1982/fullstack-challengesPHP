(function () {
    'use strict';

    const byId = (id) => document.getElementById(id);
    const deck = byId('lesson-deck');
    const panel = byId('lesson-playground');
    if (!deck || !panel) return;

    const home = panel.parentElement;
    const fileLabel = byId('lesson-playground-file');
    const form = byId('lesson-command-form');
    const commandInput = byId('lesson-command-input');
    const prompt = byId('lesson-terminal-prompt');
    const screen = byId('lesson-terminal-screen');
    const log = byId('lesson-terminal-log');
    const terminalStatus = byId('lesson-terminal-status');
    const runButton = byId('lesson-run');
    const resetButton = byId('lesson-reset');
    const stopButton = byId('lesson-stop');
    const eofButton = byId('lesson-eof');
    const encoder = new TextEncoder();
    const maxInputBytes = 8 * 1024;
    let active = null;
    let live = null;

    const editor = new window.PhpEditor({
        textarea: byId('lesson-code-input'),
        highlight: byId('lesson-code-highlight'),
        lineNumbers: byId('lesson-line-numbers'),
        onChange(code) {
            if (!active) return;
            active.code = code;
            resetButton.disabled = code === active.original;
        },
    });

    function scrollTerminal() {
        screen.scrollTop = screen.scrollHeight;
    }

    function print(text, type = '') {
        const line = document.createElement('div');
        line.className = 'terminal-line' + (type ? ' ' + type : '');
        line.textContent = text;
        log.append(line);
        while (log.childElementCount > 300) log.firstElementChild.remove();
        scrollTerminal();
    }

    function renderPrompt() {
        prompt.textContent = live ? live.partial : '$';
        form.classList.toggle('terminal-live', Boolean(live));
        commandInput.readOnly = Boolean(live && !live.waiting);
        commandInput.setAttribute('aria-label', live ? live.partial.trim() || 'Entrée du programme' : 'Commande du terminal');
        commandInput.placeholder = live?.waiting && !live.partial ? 'Saisis une réponse puis appuie sur Entrée' : '';
        const status = live?.waiting ? live.partial.trim() || 'Le programme attend une réponse.' : '';
        if (terminalStatus.textContent !== status) terminalStatus.textContent = status;
        runButton.disabled = Boolean(live);
        stopButton.disabled = !live;
        eofButton.disabled = !live?.waiting;
        scrollTerminal();
    }

    function closeExample(restoreFocus = false) {
        const example = active;
        const controller = live?.controller;
        active = null;
        live = null;
        controller?.stop();
        example.button.textContent = example.buttonLabel;
        example.button.setAttribute('aria-expanded', 'false');
        panel.hidden = true;
        home.append(panel);
        if (restoreFocus) example.button.focus();
    }

    function openExample(example) {
        if (active) closeExample();
        active = example;
        example.button.textContent = 'Fermer l’éditeur';
        example.button.setAttribute('aria-expanded', 'true');
        example.body.after(panel);
        panel.hidden = false;
        fileLabel.textContent = example.file;
        editor.setValue(example.code);
        resetButton.disabled = example.code === example.original;
        commandInput.value = '';
        log.replaceChildren();
        print('Tape php ' + example.file + ' ou utilise le bouton Exécuter.', 'info');
        renderPrompt();
        panel.scrollIntoView({ block: 'nearest' });
        editor.focus();
    }

    function writeOutput(session, text) {
        if (live !== session || !text) return;
        const lines = (session.partial + text).split(/\r?\n/);
        session.partial = lines.pop();
        if (lines.length) print(lines.join('\n'));
        session.wroteOutput = true;
        renderPrompt();
    }

    async function runExample() {
        if (!active || live) return;
        const { file } = active;
        const command = 'php ' + file;
        const session = { controller: null, partial: '', waiting: false, wroteOutput: false };
        live = session;
        commandInput.value = '';
        print('$ ' + command, 'command');
        renderPrompt();
        commandInput.focus();

        try {
            session.controller = window.atelierBrowserInteractive({
                exercise: { language: 'php', demo: { file, interactive: true } },
                command,
                files: { [file]: editor.getValue() },
            }, {
                onOutput: (text) => writeOutput(session, text),
                onInput() {
                    if (live !== session) return;
                    session.waiting = true;
                    renderPrompt();
                },
            });
            const result = await session.controller.result;
            if (live !== session) return;
            writeOutput(session, result.output);
            if (session.partial) print(session.partial);
            if (result.interrupted) {
                print('^C Programme interrompu.', 'info');
            } else if (result.timedOut) {
                print('Temps limite atteint. Vérifie les conditions d’arrêt du programme.', 'warning');
            } else if (result.truncated) {
                print('Limite de sortie atteinte.', 'warning');
            } else if (result.exitCode !== null && result.exitCode !== 0) {
                print('Code de sortie ' + result.exitCode, 'failure');
            } else if (!session.wroteOutput) {
                print('Programme terminé.', 'info');
            }
        } catch (error) {
            if (live !== session) return;
            if (session.partial) print(session.partial);
            print(error instanceof Error ? error.message : 'L’exécution de PHP a été interrompue.', 'failure');
        } finally {
            if (live === session) {
                live = null;
                commandInput.value = '';
                renderPrompt();
            }
        }
    }

    function sendLine(line) {
        if (!live?.waiting) return;
        if (line !== null && encoder.encode(line + '\n').length > maxInputBytes) {
            print('Cette ligne dépasse 8 Kio. Raccourcis-la avant de l’envoyer.', 'warning');
            return;
        }
        if (!live.controller.sendLine(line)) return;
        print(live.partial + (line === null ? '^D' : line));
        live.partial = '';
        live.waiting = false;
        commandInput.value = '';
        renderPrompt();
    }

    function stopProgram() {
        live?.controller?.stop();
        commandInput.focus();
    }

    function sendEof() {
        sendLine(null);
        commandInput.focus();
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!active) return;
        if (live) {
            sendLine(commandInput.value);
            return;
        }

        const command = commandInput.value.trim().replace(/\s+/g, ' ');
        commandInput.value = '';
        if (command === 'php ' + active.file) {
            void runExample();
        } else if (command === 'clear') {
            log.replaceChildren();
        } else if (command) {
            print('$ ' + command, 'command');
            if (command === 'help') {
                print('php ' + active.file + ' pour exécuter le programme\nclear pour effacer le terminal\nCtrl+C pour interrompre · Ctrl+D pour envoyer la fin de saisie', 'info');
            } else {
                print('Commande inconnue. Tape help pour afficher les commandes.', 'warning');
            }
        }
    });

    commandInput.addEventListener('keydown', (event) => {
        if (!live || !event.ctrlKey || event.altKey || event.metaKey || event.isComposing) return;
        const key = event.key.toLowerCase();
        if (key === 'd') {
            event.preventDefault();
            sendEof();
        } else if (key === 'c' && commandInput.selectionStart === commandInput.selectionEnd) {
            event.preventDefault();
            stopProgram();
        }
    });

    runButton.addEventListener('click', runExample);
    stopButton.addEventListener('click', stopProgram);
    eofButton.addEventListener('click', sendEof);
    byId('lesson-clear-terminal').addEventListener('click', () => {
        log.replaceChildren();
        commandInput.focus();
    });
    resetButton.addEventListener('click', () => {
        if (!active || !window.confirm('Rétablir le contenu de départ de ' + active.file + ' ?')) return;
        active.code = active.original;
        editor.setValue(active.code);
        resetButton.disabled = true;
        editor.focus();
    });

    deck.addEventListener('lesson-slide-change', () => {
        if (active?.slide.hidden) closeExample();
    });

    for (const figure of deck.querySelectorAll('.lesson-example[data-lesson-file]')) {
        const file = figure.dataset.lessonFile;
        const source = figure.querySelector('[data-lesson-source]');
        const button = figure.querySelector('button[data-lesson-try]');
        const body = figure.closest('.lesson-slide-body');
        const slide = figure.closest('.lesson-slide');
        if (!source || !button || !body || !slide || !['cours.php', 'test.php'].includes(file)) continue;

        const text = source.textContent.replace(/\r\n?/g, '\n');
        const original = /^\s*<\?(?:php(?:\s|$)|=)/i.test(text) ? text : '<?php\n' + text;
        const example = { file, body, slide, button, buttonLabel: button.textContent, original, code: original };
        button.hidden = false;
        button.addEventListener('click', () => {
            if (active === example) closeExample(true);
            else openExample(example);
        });
    }
})();
