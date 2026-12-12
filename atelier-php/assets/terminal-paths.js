(function () {
    'use strict';

    function segments(path) {
        return path === '' ? [] : path.split('/');
    }

    function resolve(cwd, path) {
        const fromHome = path === '~' || path.startsWith('~/');
        const directory = fromHome || path.startsWith('/') ? [] : segments(cwd);
        const target = fromHome ? path.slice(1) : path;

        for (const segment of segments(target)) {
            if (segment === '..') {
                directory.pop();
            } else if (segment !== '' && segment !== '.') {
                directory.push(segment);
            }
        }

        return directory.join('/');
    }

    function isDirectory(files, path) {
        return path === '' || files.some((file) => file.startsWith(path + '/'));
    }

    function list(files, path) {
        const prefix = path === '' ? '' : path + '/';
        const children = new Set();
        for (const file of files) {
            if (!file.startsWith(prefix)) continue;
            const child = file.slice(prefix.length);
            const separator = child.indexOf('/');
            children.add(separator === -1 ? child : child.slice(0, separator + 1));
        }
        return [...children].sort();
    }

    function relative(cwd, path) {
        const current = segments(cwd);
        const target = segments(path);
        let shared = 0;
        while (shared < current.length && current[shared] === target[shared]) {
            shared += 1;
        }
        return [...Array(current.length - shared).fill('..'), ...target.slice(shared)].join('/') || '.';
    }

    window.TerminalPaths = { resolve, isDirectory, list, relative };
})();
