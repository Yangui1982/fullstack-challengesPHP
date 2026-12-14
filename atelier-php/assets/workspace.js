'use strict';

const byId = (id) => document.getElementById(id);
const { exercises, runnerUnavailable, storageKey, browserRuntime, phpInteractiveAvailable, progressCsrf } = JSON.parse(byId('workspace-data').textContent);
const paths = window.TerminalPaths;
const encoder = new TextEncoder();
const maxInputBytes = 8192;
const state = new Map();
let active;
let busy = false;
let needsSignIn = false;

const elements = {
    exercises: byId('exercises'),
    tree: byId('file-tree'),
    tabs: byId('file-tabs'),
    brief: byId('brief-content'),
    screen: byId('terminal-screen'),
    log: byId('terminal-log'),
    command: byId('command-input'),
    prompt: byId('terminal-prompt'),
    demo: byId('demo-button'),
    reset: byId('reset-file'),
};

function node(tag, className = '', text = '') {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

function showStorageStatus(label, error = false) {
    const saveLabel = byId('save-label');
    if (saveLabel.textContent !== label) saveLabel.textContent = label;
    byId('save-status').dataset.error = String(error);
}

let saved;
try {
    saved = JSON.parse(localStorage.getItem(storageKey)) || {};
} catch {
    saved = {};
    showStorageStatus('Sauvegarde à vérifier', true);
}

function restoreTest(previous, testCount) {
    if (!Number.isSafeInteger(previous?.revision) || previous.total !== testCount) return null;
    if (previous.passed === null && typeof previous.ok === 'boolean') return previous;
    if (!Number.isInteger(previous.passed) || previous.passed < 0 || previous.passed > testCount) return null;
    return { ...previous, ok: previous.ok ?? (previous.passed === testCount) };
}

for (const exercise of exercises) {
    const previous = saved.exercises?.[exercise.id];
    const files = Object.fromEntries(Object.entries(exercise.files).map(([file, source]) => [
        file, typeof previous?.files?.[file] === 'string' ? previous.files[file] : source,
    ]));
    const readOnlyFiles = new Map([[exercise.testsFile, exercise.tests], ...Object.entries(exercise.support ?? {})]);
    const fileNames = [...Object.keys(files), ...readOnlyFiles.keys()];
    state.set(exercise.id, {
        exercise,
        files,
        readOnlyFiles,
        fileNames,
        file: fileNames.includes(previous?.file) ? previous.file : fileNames[0],
        revision: Number.isSafeInteger(previous?.revision) ? previous.revision : 0,
        test: restoreTest(previous?.test, exercise.testCount),
        cwd: '',
        programInput: null,
        liveProgram: null,
        logs: [{ text: 'Tape ' + commandFor(exercise.testsFile, exercise) + ' pour tester ton code ou help pour voir les commandes.', type: 'info' }],
        history: [],
        historyIndex: 0,
    });
}

function saveWorkspace() {
    // Keep saved drafts for exercises hidden until their chapter's course is completed.
    const drafts = { ...saved.exercises };
    for (const [id, draft] of state) {
        drafts[id] = {
            files: draft.files,
            file: draft.file,
            revision: draft.revision,
            test: draft.test,
        };
    }
    try {
        localStorage.setItem(storageKey, JSON.stringify({ active: active.exercise.id, exercises: drafts }));
        showStorageStatus('Brouillons enregistrés');
    } catch {
        showStorageStatus('Sauvegarde indisponible', true);
    }
}

function testsPassed(draft) {
    return draft.test?.revision === draft.revision
        && draft.test.ok;
}

const multipleChapters = new Set(exercises.map(({ chapter }) => chapter.id)).size > 1;
const chapterLists = new Map();
const exerciseButtons = new Map();

for (const exercise of exercises) {
    const { chapter } = exercise;
    if (!chapterLists.has(chapter.id)) {
        const list = node('div', 'exercise-list');
        if (multipleChapters) {
            const group = node('details', 'chapter-group');
            group.append(node('summary', 'chapter-title', chapter.title), list);
            elements.exercises.append(group);
        } else {
            elements.exercises.append(list);
        }
        chapterLists.set(chapter.id, list);
    }

    const button = node('button', 'exercise-item');
    button.type = 'button';
    button.append(node('span', 'exercise-index', exercise.number), node('span', '', exercise.title));
    button.addEventListener('click', () => selectExercise(exercise.id));
    chapterLists.get(chapter.id).append(button);
    exerciseButtons.set(exercise.id, button);
}

function updateProgress() {
    let completed = 0;
    const segments = [];
    for (const [id, draft] of state) {
        const passed = testsPassed(draft);
        const button = exerciseButtons.get(id);
        button.setAttribute('aria-current', String(draft === active));
        button.classList.toggle('done', passed);
        button.setAttribute('aria-label', [draft.exercise.number, draft.exercise.title, passed ? 'Tests réussis' : ''].filter(Boolean).join(' · '));
        completed += Number(passed);
        segments.push(node('span', passed ? 'done' : ''));
    }
    byId('course-progress').replaceChildren(...segments);
    byId('course-progress').setAttribute('aria-label', completed + ' exercices avec tous les tests réussis sur ' + exercises.length);
    byId('progress-count').textContent = completed + ' / ' + exercises.length;

    const status = byId('status-test');
    if (!active.test) {
        const count = active.exercise.testCount;
        status.textContent = count === null ? 'Tests à lancer' : count + ' tests à lancer';
        status.dataset.state = '';
    } else if (active.test.revision !== active.revision) {
        status.textContent = 'Tests à relancer';
        status.dataset.state = 'stale';
    } else if (active.test.passed !== null) {
        status.textContent = active.test.passed + '/' + active.test.total + ' tests réussis';
        status.dataset.state = testsPassed(active) ? 'passed' : 'failed';
    } else {
        status.textContent = testsPassed(active) ? 'Tests réussis' : 'Tests en échec';
        status.dataset.state = testsPassed(active) ? 'passed' : 'failed';
    }
}

const editor = new PhpEditor({
    textarea: byId('code-input'),
    highlight: byId('code-highlight'),
    lineNumbers: byId('line-numbers'),
    onChange(value) {
        if (!active.readOnlyFiles.has(active.file) && active.files[active.file] !== value) {
            active.files[active.file] = value;
            active.revision += 1;
            elements.reset.disabled = value === starter(active);
            saveWorkspace();
            updateProgress();
        }
    },
    onPosition({ line, column }) {
        byId('status-position').textContent = 'Ln ' + line + ', Col ' + column;
    },
});

function starter(draft) {
    return draft.exercise.files[draft.file].replace(/\r\n?/g, '\n');
}

function fileContents(draft) {
    return draft.readOnlyFiles.get(draft.file) ?? draft.files[draft.file];
}

function fileName(path) {
    return path.split('/').pop();
}

function fileButton(file, className) {
    const button = node('button', className);
    const icon = node('span', 'file-icon', '{ }');
    icon.setAttribute('aria-hidden', 'true');
    button.type = 'button';
    button.dataset.file = file;
    button.title = file;
    button.append(icon, node('span', 'file-name', fileName(file)));
    if (active.readOnlyFiles.has(file)) {
        button.setAttribute('aria-label', file + ', lecture seule');
        if (className.startsWith('tree-file')) {
            const mark = node('span', 'lock-mark', 'lecture');
            mark.setAttribute('aria-hidden', 'true');
            button.append(mark);
        }
    }
    button.addEventListener('click', () => {
        openFile(file);
        saveWorkspace();
    });
    return button;
}

function renderFiles() {
    const tree = document.createDocumentFragment();
    const directories = new Map([['', tree]]);
    for (const file of active.fileNames) {
        let path = '';
        for (const name of file.split('/').slice(0, -1)) {
            const child = path + name + '/';
            if (!directories.has(child)) {
                const directory = node('div', 'tree-directory');
                directory.append(node('div', 'tree-folder', name));
                directories.get(path).append(directory);
                directories.set(child, directory);
            }
            path = child;
        }
        directories.get(path).append(fileButton(file, 'tree-file'));
    }
    elements.tree.replaceChildren(tree);
    elements.tabs.replaceChildren(...active.fileNames.map((file) => fileButton(file, 'file-tab')));
    openFile(active.file);
}

function openFile(file) {
    active.file = file;
    const readOnly = active.readOnlyFiles.has(file);
    const source = fileContents(active);
    editor.setReadOnly(readOnly);
    editor.setValue(source);
    byId('code-input').setAttribute('aria-label', file + (readOnly ? ', lecture seule' : ', code ' + languageLabel(active)));
    byId('file-path').textContent = file + (readOnly ? ' · lecture seule' : '');
    elements.reset.disabled = readOnly || source.replace(/\r\n?/g, '\n') === starter(active);
    for (const button of document.querySelectorAll('[data-file]')) {
        button.setAttribute('aria-current', String(button.dataset.file === file));
    }
}

function renderBrief(exercise) {
    const content = document.createDocumentFragment();
    if (exercise.skills.length) {
        const skills = node('div', 'brief-skills');
        skills.append(...exercise.skills.map((skill) => node('span', '', skill)));
        content.append(skills);
    }
    if (exercise.description) content.append(node('p', '', exercise.description));

    if (exercise.missions.length) {
        const missions = node('div', 'brief-section');
        exercise.missions.forEach((mission, index) => {
            const details = node('details', 'mission');
            details.open = index === 0;
            details.append(node('summary', '', mission.title), node('p', '', mission.text));
            if (mission.items.length) {
                const items = node('ul');
                items.append(...mission.items.map((item) => node('li', '', item)));
                details.append(items);
            }
            missions.append(details);
        });
        content.append(missions);
    }

    if (exercise.examples.length) {
        const examples = node('div', 'brief-section');
        examples.append(node('h3', '', 'Exemples attendus'));
        for (const example of exercise.examples) {
            const item = node('dl', 'example');
            item.append(node('dt', '', example.input), node('dd', '', example.output));
            examples.append(item);
        }
        content.append(examples);
    }

    if (exercise.resources.length) {
        const resources = node('div', 'brief-section');
        resources.append(node('h3', '', 'Documentation'));
        const links = node('ul');
        for (const resource of exercise.resources) {
            const item = node('li');
            const link = node('a', '', resource.label);
            link.href = resource.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            item.append(link);
            links.append(item);
        }
        resources.append(links);
        content.append(resources);
    }
    const original = node('a', 'source-link', 'Lire l’énoncé complet');
    original.href = '?consignes=' + encodeURIComponent(exercise.id);
    original.target = '_blank';
    original.rel = 'noopener';
    content.append(original);
    elements.brief.replaceChildren(content);
    elements.brief.scrollTop = 0;
}

function selectExercise(id, persist = true) {
    active = state.get(id);
    const { exercise } = active;
    if (multipleChapters) chapterLists.get(exercise.chapter.id).parentElement.open = true;
    byId('chapter-name').textContent = exercise.chapter.title;
    byId('exercise-number').textContent = 'Exercice ' + exercise.number + ' / ' + String(exercise.chapter.exerciseCount).padStart(2, '0');
    byId('exercise-title').textContent = exercise.title;
    byId('exercise-summary').textContent = exercise.summary;
    byId('status-exercise').textContent = exercise.title;
    byId('status-language').textContent = languageLabel(active);
    byId('execution-environment').textContent = runsInBrowser(active) ? 'Exécution dans le navigateur' : 'Environnement local';
    elements.demo.textContent = exercise.demo?.label ?? '';
    elements.demo.hidden = !exercise.demo;
    elements.command.value = '';
    active.historyIndex = active.history.length;
    editor.setLanguage(exercise.language);
    renderFiles();
    renderBrief(exercise);
    renderLog();
    renderPrompt();
    updateProgress();
    showRunnerStatus();
    setBusy(busy);
    if (persist) saveWorkspace();
}

function renderLog() {
    elements.log.replaceChildren(...active.logs.map(({ text, type }) => node('div', 'terminal-line ' + type, text)));
    scrollTerminal();
}

function scrollTerminal() {
    elements.screen.scrollTop = elements.screen.scrollHeight;
}

function promptText(draft) {
    if (draft.liveProgram) return draft.liveProgram.partial;
    const input = draft.programInput;
    if (input) return (input.fields[input.lines.length]?.label ?? 'Réponse') + ' >';
    return draft.cwd ? '/' + draft.cwd + ' $' : '$';
}

function renderPrompt() {
    const live = active.liveProgram;
    const input = active.programInput;
    const label = input?.fields[input.lines.length]?.label;
    elements.prompt.textContent = promptText(active);
    elements.command.form.classList.toggle('terminal-live', Boolean(live));
    elements.command.readOnly = Boolean(live && !live.waiting);
    if (live) {
        elements.command.setAttribute('aria-label', live.partial.trim() || 'Entrée du programme');
        elements.command.placeholder = '';
    } else {
        elements.command.setAttribute('aria-label', input ? label || 'Réponse au programme' : 'Commande du terminal');
        elements.command.placeholder = label && input.examples[input.lines.length] !== undefined
            ? 'Ex. ' + input.examples[input.lines.length] : '';
    }
    scrollTerminal();
}

function appendLog(draft, entries) {
    const tail = entries.slice(-2000);
    draft.logs.push(...tail);
    if (draft.logs.length > 2000) {
        draft.logs.splice(0, draft.logs.length - 2000);
    }
    if (draft === active) {
        const newLines = document.createDocumentFragment();
        for (const { text, type } of tail) {
            newLines.append(node('div', 'terminal-line ' + type, text));
        }
        elements.log.append(newLines);
        while (elements.log.childElementCount > draft.logs.length) {
            elements.log.firstElementChild.remove();
        }
        scrollTerminal();
    }
}

function print(draft, text, type = '') {
    appendLog(draft, [{ text, type }]);
}

function clearTerminal() {
    active.logs = [];
    renderLog();
}

function languageLabel(draft) {
    return draft.exercise.language === 'javascript' ? 'JavaScript' : 'PHP';
}

function terminalCommandName(exercise) {
    return exercise.language === 'javascript' ? 'js' : 'php';
}

function commandFor(file, exercise = active.exercise) {
    return terminalCommandName(exercise) + ' ' + file;
}

function runsInBrowser(draft) {
    return browserRuntime || draft.exercise.language === 'javascript';
}

function unavailableFor(draft) {
    return draft.exercise.language === 'javascript' ? null : runnerUnavailable;
}

function setBusy(value) {
    busy = value;
    const interactivePhp = active.exercise.language === 'php' && active.exercise.demo?.interactive;
    elements.demo.disabled = busy || needsSignIn || Boolean(active.programInput)
        || (!interactivePhp && Boolean(unavailableFor(active)));
}

function showRunnerStatus() {
    const message = byId('runner-message');
    if (needsSignIn) {
        const link = node('a', '', 'Se reconnecter');
        link.href = 'connexion.php?session=expiree';
        message.replaceChildren('Session de classe expirée. ', link);
    } else {
        message.textContent = unavailableFor(active) || '';
    }
    message.hidden = message.textContent === '';
}

function lineType(line) {
    if (/^\[OK\]/.test(line)) return 'success';
    if (/^\[(ECHEC|ERREUR|KO)\]/.test(line)) return 'failure';
    return '';
}

async function runNative(draft, command, input) {
    const response = await fetch('runner.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ exercise: draft.exercise.id, command, files: draft.files, input, cwd: draft.cwd }),
    });
    const result = await response.json();
    if (result.signInRequired) {
        needsSignIn = true;
        showRunnerStatus();
    }
    if (!response.ok) throw new Error(result.error || 'Erreur pendant l’exécution.');
    return result;
}

function browserRequest(draft, command, input = '') {
    const { id, language, testsFile, tests, support, testCount, demo } = draft.exercise;
    return {
        exercise: { id, language, testsFile, tests, support, testCount, demo },
        command,
        files: draft.files,
        input,
        cwd: draft.cwd,
    };
}

async function sendBrowserProgress(draft, result) {
    const summary = result.summary?.total === draft.exercise.testCount ? result.summary : null;
    try {
        const response = await fetch('progress-web.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Atelier-CSRF': progressCsrf },
            body: JSON.stringify({
                exercise: draft.exercise.id,
                passed: summary?.passed ?? null,
                total: summary?.total ?? null,
                success: result.exitCode === 0,
            }),
        });
        const acknowledgement = await response.json();
        if (acknowledgement.signInRequired) {
            needsSignIn = true;
            showRunnerStatus();
        }
        if (!response.ok || acknowledgement.ok !== true) throw new Error();
    } catch {
        print(draft, needsSignIn
            ? 'Reconnecte-toi puis relance les tests pour transmettre le résultat.'
            : 'Résultat calculé. Le suivi de classe est indisponible. Relance les tests pour réessayer.', 'warning');
    }
}

function canRun(draft, unavailable = unavailableFor(draft)) {
    const reason = unavailable
        || (needsSignIn && 'Reconnecte-toi pour exécuter ton code.')
        || (busy && 'Une exécution est déjà en cours.');
    if (reason) print(draft, reason, 'warning');
    return !reason;
}

async function run(command, input = '') {
    const draft = active;
    if (!canRun(draft)) return;
    const revision = draft.revision;
    const isTest = command === commandFor(draft.exercise.testsFile, draft.exercise);

    setBusy(true);
    try {
        const result = runsInBrowser(draft)
            ? await window.atelierBrowserRun(browserRequest(draft, command, input))
            : await runNative(draft, command, input);
        const output = result.output.replace(/\r\n?/g, '\n').replace(/\n$/, '');
        if (output) appendLog(draft, output.split('\n').map((text) => ({ text, type: lineType(text) })));
        if (result.timedOut) print(draft, 'Temps limite atteint. Vérifie les conditions d’arrêt de ton programme.', 'warning');
        if (result.truncated) print(draft, 'Limite de sortie atteinte.', 'warning');
        if (result.exitCode !== null) {
            print(draft, 'Code de sortie ' + result.exitCode, result.exitCode === 0 ? 'info' : 'failure');
        }
        if (result.syncWarning) print(draft, result.syncWarning, 'warning');
        if (isTest && draft.revision === revision) {
            draft.test = {
                passed: result.summary?.total === draft.exercise.testCount ? result.summary.passed : null,
                total: draft.exercise.testCount,
                ok: result.exitCode === 0,
                revision,
            };
            saveWorkspace();
            updateProgress();
        }
        if (isTest && progressCsrf && runsInBrowser(draft)) {
            await sendBrowserProgress(draft, result);
        }
    } catch (error) {
        print(draft, error instanceof SyntaxError
            ? 'Réponse PHP illisible. Vérifie que le serveur local est démarré.'
            : error.message, 'failure');
    } finally {
        setBusy(false);
    }
}

function writeProgramOutput(draft, live, text) {
    if (text === '') return;
    live.outputSeen = true;
    const lines = (live.partial + text).split(/\r?\n/);
    live.partial = lines.pop();
    if (lines.length) appendLog(draft, lines.map((line) => ({ text: line, type: '' })));
    if (draft === active) renderPrompt();
}

async function startLiveProgram(command) {
    const draft = active;
    const unavailable = phpInteractiveAvailable ? null : 'Le moteur interactif PHP est indisponible. Prépare le moteur du navigateur avec les commandes du guide de l’atelier.';
    if (!canRun(draft, unavailable)) return;

    const live = { partial: '', waiting: false, requestedInput: false, outputSeen: false, controller: null };
    draft.liveProgram = live;
    setBusy(true);
    renderPrompt();
    elements.command.focus();

    try {
        live.controller = window.atelierBrowserInteractive(browserRequest(draft, command), {
            onOutput(text) {
                writeProgramOutput(draft, live, text);
            },
            onInput() {
                live.waiting = true;
                live.requestedInput = true;
                if (draft === active) renderPrompt();
            },
        });
        const result = await live.controller.result;
        writeProgramOutput(draft, live, result.output);
        if (live.partial || result.interrupted) print(draft, live.partial + (result.interrupted ? '^C' : ''));
        if (result.timedOut) print(draft, 'Temps limite atteint. Vérifie les conditions d’arrêt de ton programme.', 'warning');
        if (result.truncated) print(draft, 'Limite de sortie atteinte.', 'warning');
        if (result.exitCode !== null && result.exitCode !== 0) print(draft, 'Code de sortie ' + result.exitCode, 'failure');
        if (result.exitCode === 0 && !live.requestedInput && !live.outputSeen) {
            print(draft, 'Le programme s’est terminé sans afficher de texte ni demander de saisie. Vérifie le contenu de ' + draft.exercise.demo.file + '.', 'info');
        }
    } catch (error) {
        if (live.partial) print(draft, live.partial);
        print(draft, error.message, 'failure');
    } finally {
        draft.liveProgram = null;
        if (draft === active) {
            elements.command.value = '';
            renderPrompt();
        }
        setBusy(false);
    }
}

function sendLiveLine(line) {
    const live = active.liveProgram;
    if (!live.waiting) return;
    if (line !== null && encoder.encode(line + '\n').length > maxInputBytes) {
        print(active, 'Cette ligne est trop longue. Raccourcis-la avant de l’envoyer.', 'warning');
        return;
    }
    if (!live.controller.sendLine(line)) return;

    if (line !== null) {
        print(active, live.partial + line);
        live.partial = '';
    }
    live.waiting = false;
    elements.command.value = '';
    renderPrompt();
}

function startProgramInput(command, demo) {
    if (!canRun(active)) return;
    active.programInput = {
        command,
        fields: demo.fields,
        examples: demo.input.replace(/\r\n?/g, '\n').replace(/\n$/, '').split('\n'),
        lines: [],
        bytes: 0,
    };
    print(active, demo.fields.length
        ? 'Valide chaque réponse avec Entrée. Le programme s’exécute après la dernière réponse. Ctrl+C annule la saisie.'
        : 'Valide chaque réponse avec Entrée. Tape :fin ou appuie sur Ctrl+D pour lancer le programme. Ctrl+C annule la saisie.', 'info');
    renderPrompt();
    setBusy(busy);
    elements.command.focus();
}

function closeProgramInput() {
    const input = active.programInput;
    active.programInput = null;
    elements.command.value = '';
    renderPrompt();
    setBusy(busy);
    return input;
}

function finishProgramInput() {
    const { command, lines } = closeProgramInput();
    run(command, lines.length ? lines.join('\n') + '\n' : '');
}

function acceptProgramLine(value) {
    const input = active.programInput;
    if (!input.fields.length && value === ':fin') {
        finishProgramInput();
        return true;
    }

    const bytes = encoder.encode(value + '\n').length;
    if (input.bytes + bytes > maxInputBytes) {
        print(active, 'Limite de saisie atteinte. Raccourcis la ligne ou efface-la avant de terminer avec Ctrl+D.', 'warning');
        return false;
    }

    print(active, promptText(active) + ' ' + value);
    elements.command.value = '';
    input.lines.push(value);
    input.bytes += bytes;
    if (input.lines.length === input.fields.length) {
        finishProgramInput();
    } else {
        renderPrompt();
    }
    return true;
}

function execute(command) {
    const { cwd, fileNames, exercise } = active;
    if (command === 'clear') {
        clearTerminal();
        return;
    }

    print(active, promptText(active) + ' ' + command, 'command');
    const [, name, rawArgument = ''] = /^(\S+)(?:\s+([\s\S]*))?$/.exec(command);
    const argument = rawArgument.replace(/^(["'])(.*)\1$/, '$2');

    if (name === 'help' && !argument) {
        const scripts = [exercise.testsFile, exercise.demo?.file].filter(Boolean)
            .map((file) => commandFor(paths.relative(cwd, file)));
        print(active, [...scripts, commandFor('--version'), 'cd [dossier]', 'ls [dossier]', 'pwd', 'clear', 'help'].join('   '), 'info');
        return;
    }
    if (name === 'pwd' && !argument) {
        print(active, '/' + cwd);
        return;
    }
    if (name === 'cd') {
        const directory = paths.resolve(cwd, argument || '~');
        if (paths.isDirectory(fileNames, directory)) {
            active.cwd = directory;
            renderPrompt();
        } else {
            print(active, 'Dossier introuvable (' + argument + ').', 'warning');
        }
        return;
    }
    if (name === 'ls') {
        const target = paths.resolve(cwd, argument);
        if (fileNames.includes(target)) {
            print(active, fileName(target));
        } else if (paths.isDirectory(fileNames, target)) {
            const entries = paths.list(fileNames, target);
            if (entries.length) print(active, entries.join('  '));
        } else {
            print(active, 'Chemin introuvable (' + argument + ').', 'warning');
        }
        return;
    }
    if (name !== terminalCommandName(exercise)) {
        print(active, 'Commande inconnue. Tape help pour afficher les commandes.', 'warning');
        return;
    }
    if (argument === '--version' || argument === '-v') {
        run(commandFor('--version'));
        return;
    }

    const file = paths.resolve(cwd, argument);
    if (file === exercise.testsFile) {
        run(commandFor(file));
    } else if (file === exercise.demo?.file) {
        if (exercise.demo.interactive && exercise.language === 'php') {
            startLiveProgram(commandFor(file));
        } else if (exercise.demo.interactive) {
            startProgramInput(commandFor(file), exercise.demo);
        } else {
            run(commandFor(file));
        }
    } else if (fileNames.includes(file)) {
        print(active, 'Ce fichier sert à l’exercice. Tape help pour voir les fichiers à exécuter.', 'warning');
    } else {
        print(active, 'Fichier introuvable (' + (argument || '/') + '). Tape ls pour afficher les fichiers.', 'warning');
    }
}

byId('command-form').addEventListener('submit', (event) => {
    event.preventDefault();
    if (active.liveProgram) {
        sendLiveLine(elements.command.value);
        return;
    }
    if (active.programInput) {
        acceptProgramLine(elements.command.value);
        return;
    }

    const command = elements.command.value.trim();
    if (!command) return;
    active.history.push(command);
    active.historyIndex = active.history.length;
    elements.command.value = '';
    execute(command);
});

elements.screen.addEventListener('click', (event) => {
    if (event.target !== elements.command && window.getSelection()?.isCollapsed) {
        elements.command.focus();
    }
});

elements.command.addEventListener('keydown', (event) => {
    if (active.liveProgram) {
        if (event.ctrlKey && event.key.toLowerCase() === 'd') {
            event.preventDefault();
            sendLiveLine(elements.command.value || null);
        } else if (event.ctrlKey && event.key.toLowerCase() === 'c'
            && elements.command.selectionStart === elements.command.selectionEnd) {
            event.preventDefault();
            active.liveProgram.controller?.stop();
        }
        return;
    }
    if (active.programInput) {
        if (event.ctrlKey && event.key.toLowerCase() === 'd') {
            event.preventDefault();
            if (elements.command.value && !acceptProgramLine(elements.command.value)) return;
            if (active.programInput) finishProgramInput();
        } else if (event.ctrlKey && event.key.toLowerCase() === 'c'
            && elements.command.selectionStart === elements.command.selectionEnd) {
            event.preventDefault();
            closeProgramInput();
            print(active, 'Saisie annulée.', 'info');
        }
        return;
    }
    if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
    event.preventDefault();
    const offset = event.key === 'ArrowUp' ? -1 : 1;
    active.historyIndex = Math.max(0, Math.min(active.history.length, active.historyIndex + offset));
    elements.command.value = active.history[active.historyIndex] || '';
});

elements.demo.addEventListener('click', () => {
    execute(commandFor(paths.relative(active.cwd, active.exercise.demo.file)));
    elements.command.focus();
});
byId('clear-terminal').addEventListener('click', () => {
    clearTerminal();
    elements.command.focus();
});

elements.reset.addEventListener('click', () => {
    if (active.readOnlyFiles.has(active.file)) return;
    if (!window.confirm('Rétablir le contenu de départ de ' + active.file + ' ?')) return;
    active.files[active.file] = active.exercise.files[active.file];
    active.revision += 1;
    openFile(active.file);
    saveWorkspace();
    updateProgress();
    editor.focus();
});

byId('download-file').addEventListener('click', () => {
    const source = fileContents(active);
    const link = node('a');
    link.download = fileName(active.file);
    link.href = URL.createObjectURL(new Blob([source], { type: 'text/plain;charset=utf-8' }));
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(link.href), 5000);
});

byId('help-button').addEventListener('click', () => byId('help-dialog').showModal());

selectExercise(state.has(saved.active) ? saved.active : exercises[0].id, false);
