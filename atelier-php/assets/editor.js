(() => {
    'use strict';

    const indentWidth = 4;
    const phpKeywords = new Set((
        'abstract and array as bool break callable case catch class clone const continue ' +
        'declare default die do echo else elseif empty enddeclare endfor endforeach endif ' +
        'endswitch endwhile enum eval exit extends false final finally float fn for foreach ' +
        'function global goto if implements include include_once instanceof insteadof int ' +
        'interface isset iterable list match mixed namespace never new null object or parent ' +
        'print private protected public readonly require require_once return self static string ' +
        'switch throw trait true try unset use var void while xor yield '
    ).trim().split(' '));

    const javascriptKeywords = new Set((
        'as async await break case catch class const continue debugger default delete do else export extends false ' +
        'finally for from function get if import in instanceof let new null of return set static super switch ' +
        'this throw true try typeof undefined var void while with yield'
    ).split(' '));

    const phpTokens = new RegExp([
        String.raw`(?<tag><\?(?:php\b|=)?|\?>)`,
        String.raw`(?<comment>//[^\n]*|\#(?!\[)[^\n]*|/\*[\s\S]*?(?:\*/|$))`,
        String.raw`(?<string>"(?:\\[\s\S]|[^"\\])*"?|'(?:\\[\s\S]|[^'\\])*'?|\x60(?:\\[\s\S]|[^\x60\\])*\x60?)`,
        String.raw`(?<variable>\$[a-z_\u0080-\uffff][a-z0-9_\u0080-\uffff]*)`,
        String.raw`(?<number>0x[0-9a-f_]+|0b[01_]+|0o[0-7_]+|(?:\d[\d_]*(?:\.[\d_]*)?|\.\d[\d_]*)(?:e[+-]?\d[\d_]*)?)`,
        String.raw`(?<identifier>[a-z_\u0080-\uffff][a-z0-9_\u0080-\uffff]*)`,
        String.raw`(?<operator>[!%&*+\-/:<=>?^|~.@])`,
    ].join('|'), 'gi');
    const javascriptTokens = new RegExp([
        String.raw`(?<comment>//[^\n]*|/\*[\s\S]*?(?:\*/|$))`,
        String.raw`(?<string>"(?:\\[\s\S]|[^"\\])*"?|'(?:\\[\s\S]|[^'\\])*'?|\x60(?:\\[\s\S]|[^\x60\\])*\x60?)`,
        String.raw`(?<number>0x[0-9a-f_]+|0b[01_]+|0o[0-7_]+|(?:\d[\d_]*(?:\.[\d_]*)?|\.\d[\d_]*)(?:e[+-]?\d[\d_]*)?)n?`,
        String.raw`(?<identifier>[$a-z_\u0080-\uffff][$a-z0-9_\u0080-\uffff]*)`,
        String.raw`(?<operator>[!%&*+\-/:<=>?^|~.@])`,
    ].join('|'), 'gi');
    const functionCall = /\s*\(/y;

    function highlightCode(value, element, language) {
        const javascript = language === 'javascript';
        const tokens = javascript ? javascriptTokens : phpTokens;
        const keywords = javascript ? javascriptKeywords : phpKeywords;
        const document = element.ownerDocument;
        const fragment = document.createDocumentFragment();
        let offset = 0;

        for (const match of value.matchAll(tokens)) {
            const [token] = match;
            const end = match.index + token.length;
            let type = Object.keys(match.groups).find((key) => match.groups[key] !== undefined);

            if (type === 'identifier') {
                type = '';
                functionCall.lastIndex = end;
                if (keywords.has(javascript ? token : token.toLowerCase())) {
                    type = 'keyword';
                } else if (functionCall.test(value)) {
                    type = 'function';
                }
            }

            if (offset < match.index) fragment.append(value.slice(offset, match.index));
            if (type) {
                const span = document.createElement('span');
                span.className = `php-${type}`;
                span.textContent = token;
                fragment.append(span);
            } else {
                fragment.append(token);
            }
            offset = end;
        }

        fragment.append(value.slice(offset));
        if (value === '' || value.endsWith('\n')) {
            fragment.append(' ');
        }
        element.replaceChildren(fragment);
    }

    function lineStartAt(value, offset) {
        return offset === 0 ? 0 : value.lastIndexOf('\n', offset - 1) + 1;
    }

    function spacesToNextTab(line) {
        let column = 0;
        for (const character of line) {
            column += character === '\t' ? indentWidth - (column % indentWidth) : 1;
        }
        return indentWidth - (column % indentWidth);
    }

    class PhpEditor {
        constructor({ textarea, highlight, lineNumbers, onChange = () => {}, onPosition = () => {} }) {
            this.textarea = textarea;
            this.highlight = highlight;
            this.lineNumbers = lineNumbers;
            this.onChange = onChange;
            this.onPosition = onPosition;
            this.allowNextTab = false;
            this.language = 'php';

            textarea.wrap = 'off';
            textarea.addEventListener('input', () => this.updateFromInput());
            textarea.addEventListener('scroll', () => this.syncScroll());
            textarea.addEventListener('keydown', (event) => this.handleKeyDown(event));
            textarea.addEventListener('blur', () => { this.allowNextTab = false; });
            for (const event of ['focus', 'select', 'selectionchange', 'click', 'keyup']) {
                textarea.addEventListener(event, () => this.updatePosition());
            }

            this.render();
            this.updatePosition();
        }

        getValue() {
            return this.textarea.value;
        }

        setValue(value) {
            this.textarea.value = value;
            this.textarea.setSelectionRange(0, 0);
            this.textarea.scrollTop = 0;
            this.textarea.scrollLeft = 0;
            this.render();
            this.updatePosition();
        }

        setReadOnly(readOnly) {
            this.textarea.readOnly = readOnly;
        }

        setLanguage(language) {
            this.language = language;
        }

        focus() {
            this.textarea.focus({ preventScroll: true });
        }

        render() {
            const value = this.getValue();
            if (value !== this.renderedValue || this.language !== this.renderedLanguage) {
                highlightCode(value, this.highlight, this.language);
                const count = value.split('\n').length;
                if (count !== this.lineCount) {
                    this.lineNumbers.textContent = Array.from({ length: count }, (_, index) => index + 1).join('\n');
                    this.lineCount = count;
                }
                this.renderedValue = value;
                this.renderedLanguage = this.language;
            }
            this.syncScroll();
        }

        syncScroll() {
            const { scrollLeft, scrollTop } = this.textarea;
            this.highlight.style.transform = `translate(${-scrollLeft}px, ${-scrollTop}px)`;
            this.lineNumbers.style.transform = `translateY(${-scrollTop}px)`;
        }

        updateFromInput() {
            const changed = this.getValue() !== this.renderedValue;
            this.render();
            this.updatePosition();
            if (changed) {
                this.onChange(this.getValue());
            }
        }

        updatePosition() {
            const { selectionDirection, selectionStart, selectionEnd } = this.textarea;
            const cursor = selectionDirection === 'backward' ? selectionStart : selectionEnd;
            const lines = this.getValue().slice(0, cursor).split('\n');
            const line = lines.length;
            const column = Array.from(lines[line - 1]).length + 1;

            if (line !== this.line || column !== this.column) {
                this.line = line;
                this.column = column;
                this.onPosition({ line, column });
            }
        }

        handleKeyDown(event) {
            if (event.key === 'Escape') {
                this.allowNextTab = true;
                return;
            }

            const allowFocusChange = this.allowNextTab;
            this.allowNextTab = false;
            if (event.key !== 'Tab' || allowFocusChange || this.textarea.readOnly ||
                event.ctrlKey || event.altKey || event.metaKey || event.isComposing) {
                return;
            }

            event.preventDefault();
            const value = this.getValue();
            const { selectionStart: start, selectionEnd: end, selectionDirection: direction } = this.textarea;
            const firstLineStart = lineStartAt(value, start);

            if (start === end && !event.shiftKey) {
                const width = spacesToNextTab(value.slice(firstLineStart, start));
                this.replaceRange(' '.repeat(width), start, end, start + width, end + width, direction);
                return;
            }

            const lastSelectedCharacter = end > start && value[end - 1] === '\n' ? end - 1 : end;
            const lastLineStart = lineStartAt(value, lastSelectedCharacter);
            const nextLineBreak = value.indexOf('\n', lastSelectedCharacter);
            const lastLineEnd = nextLineBreak === -1 ? value.length : nextLineBreak;
            const lines = value.slice(firstLineStart, lastLineEnd).split('\n');
            let newStart = start;
            let newEnd = end;
            const replacement = lines.map((line, index) => {
                if (!event.shiftKey) {
                    newEnd += indentWidth;
                    if (index === 0) newStart += indentWidth;
                    return ' '.repeat(indentWidth) + line;
                }

                const removable = line.match(/^(?: {1,4}|\t)/)?.[0].length ?? 0;
                if (index === 0) newStart -= Math.min(removable, start - firstLineStart);
                newEnd -= index === lines.length - 1 ? Math.min(removable, end - lastLineStart) : removable;
                return line.slice(removable);
            }).join('\n');

            if (replacement !== value.slice(firstLineStart, lastLineEnd)) {
                this.replaceRange(replacement, firstLineStart, lastLineEnd, newStart, newEnd, direction);
            }
        }

        replaceRange(replacement, start, end, newStart, newEnd, direction) {
            const textarea = this.textarea;
            const document = textarea.ownerDocument;
            textarea.setSelectionRange(start, end);
            // An editing command keeps Tab operations in the browser's undo history.
            const command = replacement === '' ? 'delete' : 'insertText';
            if (!document.execCommand?.(command, false, replacement)) {
                textarea.setRangeText(replacement, start, end, 'end');
            }
            textarea.setSelectionRange(newStart, newEnd, direction);
            this.updateFromInput();
        }
    }

    window.PhpEditor = PhpEditor;
})();
