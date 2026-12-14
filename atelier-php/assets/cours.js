'use strict';

const deck = document.getElementById('lesson-deck');
const slides = Array.from(deck.querySelectorAll('.lesson-slide'));
const navigation = document.getElementById('lesson-navigation');
const previous = document.getElementById('lesson-previous');
const next = document.getElementById('lesson-next');
const counter = document.getElementById('lesson-counter');
const progress = document.getElementById('lesson-progress');
const fullscreen = document.getElementById('lesson-fullscreen');

let activeSlide = 0;

function showSlide(position, moveFocus = true) {
    if (position < 0 || position >= slides.length) return;

    activeSlide = position;
    slides.forEach((slide, index) => {
        slide.hidden = index !== activeSlide;
    });
    previous.disabled = activeSlide === 0;
    next.disabled = activeSlide === slides.length - 1;
    counter.textContent = `Diapositive ${activeSlide + 1} / ${slides.length}`;
    progress.value = activeSlide + 1;
    deck.dispatchEvent(new Event('lesson-slide-change'));

    if (moveFocus) slides[activeSlide].querySelector('h2').focus();
}

deck.dataset.enhanced = '';
showSlide(0, false);
navigation.hidden = false;

previous.addEventListener('click', () => showSlide(activeSlide - 1));
next.addEventListener('click', () => showSlide(activeSlide + 1));

document.addEventListener('keydown', (event) => {
    if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey
        || event.target.closest('input, textarea, select, pre, [contenteditable], #lesson-playground')) return;

    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        showSlide(activeSlide + (event.key === 'ArrowLeft' ? -1 : 1));
    }
});

if (document.fullscreenEnabled && typeof deck.requestFullscreen === 'function') {
    fullscreen.hidden = false;
    fullscreen.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement === deck) {
                await document.exitFullscreen();
            } else {
                await deck.requestFullscreen();
            }
        } catch {
            fullscreen.hidden = true;
        }
    });
    deck.addEventListener('fullscreenchange', () => {
        fullscreen.textContent = document.fullscreenElement === deck ? 'Quitter le plein écran' : 'Plein écran';
    });
}
