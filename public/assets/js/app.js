'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const publicHeader = document.querySelector('[data-public-header]');
    if (publicHeader) {
        const updateHeader = () => {
            publicHeader.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        updateHeader();
        window.addEventListener('scroll', updateHeader, { passive: true });
    }

    const menuButton = document.querySelector('.menu-toggle');
    const menu = document.getElementById('primary-links');

    if (menuButton && menu) {
        const closeMenu = () => {
            menuButton.setAttribute('aria-expanded', 'false');
            menu.classList.remove('is-open');
        };

        menuButton.addEventListener('click', () => {
            const expanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!expanded));
            menu.classList.toggle('is-open', !expanded);
        });

        menu.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('a, button')) {
                closeMenu();
            }
        });

        document.addEventListener('click', (event) => {
            if (
                menu.classList.contains('is-open')
                && event.target instanceof Node
                && !menu.contains(event.target)
                && !menuButton.contains(event.target)
            ) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menu.classList.contains('is-open')) {
                closeMenu();
                menuButton.focus();
            }
        });
    }

    const revealItems = document.querySelectorAll('[data-reveal]');
    if (revealItems.length > 0) {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduceMotion && 'IntersectionObserver' in window) {
            document.documentElement.classList.add('has-reveal');
            const revealObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });

            revealItems.forEach((item) => revealObserver.observe(item));
        } else {
            revealItems.forEach((item) => item.classList.add('is-visible'));
        }
    }

    document.querySelectorAll('[data-dialog-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const dialogId = trigger.getAttribute('data-dialog-open');
            const dialog = dialogId ? document.getElementById(dialogId) : null;
            if (dialog instanceof HTMLDialogElement) {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-confirm-classification]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const classification = form.querySelector('[name="classification_code"]');
            const currentClassification = form.getAttribute('data-current-classification') || '';
            if (
                classification instanceof HTMLSelectElement
                && classification.value !== currentClassification
                && !window.confirm('Are you sure you want to change your driver classification?')
            ) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-confirm-enrollment]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const courseTitle = form.getAttribute('data-course-title') || 'this course';
            if (!window.confirm(`Enroll in "${courseTitle}"?`)) {
                event.preventDefault();
            }
        });
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }

    document.querySelectorAll('[data-confirm-delete-document]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Delete this document and its stored extracted results?')) {
                event.preventDefault();
            }
        });
    });

    const exam = document.querySelector('[data-exam-taking]');
    if (exam) {
        const csrf = exam.querySelector('input[name="_token"]');
        let currentIndex = 0;
        const panels = Array.from(exam.querySelectorAll('[data-question-panel]'));
        const navButtons = Array.from(exam.querySelectorAll('[data-question-nav]'));
        const timer = exam.querySelector('[data-exam-timer]');
        const submitForm = exam.querySelector('[data-exam-submit]');

        const showQuestion = (index) => {
            currentIndex = Math.max(0, Math.min(index, panels.length - 1));
            panels.forEach((panel, panelIndex) => {
                panel.hidden = panelIndex !== currentIndex;
            });
            navButtons.forEach((button, buttonIndex) => {
                button.classList.toggle('is-current', buttonIndex === currentIndex);
            });
        };

        navButtons.forEach((button, index) => {
            button.addEventListener('click', () => showQuestion(index));
        });

        const prev = exam.querySelector('[data-exam-prev]');
        const next = exam.querySelector('[data-exam-next]');
        prev?.addEventListener('click', () => showQuestion(currentIndex - 1));
        next?.addEventListener('click', () => showQuestion(currentIndex + 1));

        exam.querySelectorAll('input[type="radio"][data-question-id]').forEach((radio) => {
            radio.addEventListener('change', async () => {
                if (!(radio instanceof HTMLInputElement)) return;
                const body = new URLSearchParams({
                    _token: csrf instanceof HTMLInputElement ? csrf.value : '',
                    attempt_id: radio.dataset.attemptId || '',
                    question_id: radio.dataset.questionId || '',
                    choice_id: radio.value,
                });
                const response = await fetch('/practice-exam/answer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body,
                });
                if (!response.ok) {
                    radio.checked = false;
                    window.alert('The answer could not be saved. The examination may have expired.');
                    return;
                }
                const nav = navButtons.find((button) => button.dataset.questionId === radio.dataset.questionId);
                nav?.classList.add('is-answered');
            });
        });

        const expires = Number(exam.dataset.expires || 0) * 1000;
        const tick = () => {
            const remaining = Math.max(0, Math.floor((expires - Date.now()) / 1000));
            if (timer) {
                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;
                timer.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            }
            if (remaining <= 0 && submitForm instanceof HTMLFormElement) {
                submitForm.submit();
            } else {
                window.setTimeout(tick, 1000);
            }
        };
        tick();
    }
});
