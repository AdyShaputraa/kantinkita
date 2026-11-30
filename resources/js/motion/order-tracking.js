const ROOT_SELECTOR = '[data-motion="order-tracking"]';

const reduceMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

let motionPromise = null;

const loadMotion = () => {
    motionPromise ??= import('./runtime');

    return motionPromise;
};

const safely = (task) => {
    Promise.resolve()
        .then(task)
        .catch(() => {
            // Animasi bersifat penyempurna; konten tetap tampil bila gagal dimuat.
        });
};

const number = (value, fallback = 0) => {
    const parsed = Number.parseFloat(value ?? '');

    return Number.isFinite(parsed) ? parsed : fallback;
};

const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));

const scaleTransform = (progress) => `scaleX(${clamp(progress)})`;

const supportsViewportDetection = () => 'IntersectionObserver' in window;

const copyText = async (text) => {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);

            return true;
        } catch (error) {
            // Lanjut ke cara lama bila izin clipboard ditolak.
        }
    }

    const area = document.createElement('textarea');

    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '0';
    area.style.left = '-9999px';

    document.body.appendChild(area);
    area.select();

    let copied = false;

    try {
        copied = document.execCommand('copy');
    } catch (error) {
        copied = false;
    }

    area.remove();

    return copied;
};

const applyFinalProgress = (root) => {
    root.querySelectorAll('[data-stepper-fill], [data-progress-fill]').forEach((fill) => {
        if (! (fill instanceof HTMLElement)) {
            return;
        }

        fill.style.transform = scaleTransform(number(fill.dataset.progress));
    });
};

const initCopyCode = (root) => {
    const button = root.querySelector('[data-copy-code]');

    if (! (button instanceof HTMLButtonElement)) {
        return;
    }

    const label = button.querySelector('[data-copy-label]');
    const idleIcon = button.querySelector('[data-copy-icon="idle"]');
    const doneIcon = button.querySelector('[data-copy-icon="done"]');
    let resetTimer = null;

    button.addEventListener('click', () => {
        safely(async () => {
            const copied = await copyText(button.dataset.copyCode ?? '');

            if (label) {
                label.textContent = copied
                    ? button.dataset.labelCopied
                    : button.dataset.labelFailed;
            }

            idleIcon?.classList.toggle('hidden', copied);
            doneIcon?.classList.toggle('hidden', ! copied);

            if (copied && ! reduceMotion()) {
                const { animate } = await loadMotion();

                animate(button, { scale: [1, 1.03, 1] }, { duration: 0.3, ease: 'easeOut' });
            }

            window.clearTimeout(resetTimer);
            resetTimer = window.setTimeout(() => {
                if (label) {
                    label.textContent = button.dataset.labelDefault;
                }

                idleIcon?.classList.remove('hidden');
                doneIcon?.classList.add('hidden');
            }, 1600);
        });
    });
};

const initStepper = (root) => {
    const fill = root.querySelector('[data-stepper-fill]');

    if (! (fill instanceof HTMLElement)) {
        return;
    }

    const progress = clamp(number(fill.dataset.progress));

    if (reduceMotion()) {
        fill.style.transform = scaleTransform(progress);

        return;
    }

    safely(async () => {
        const { animate, stagger } = await loadMotion();

        const dots = [...root.querySelectorAll('[data-stepper-dot]')]
            .filter((dot) => ['done', 'current', 'cancelled'].includes(dot.dataset.stepState));

        fill.style.transformOrigin = 'left';
        fill.style.transform = scaleTransform(0);

        animate(fill, { scaleX: progress }, { duration: 0.7, ease: 'easeOut' });

        if (dots.length > 0) {
            animate(
                dots,
                { scale: [0.6, 1], opacity: [0.55, 1] },
                {
                    type: 'spring',
                    visualDuration: 0.35,
                    bounce: 0.22,
                    delay: stagger(0.06),
                },
            );
        }
    });
};

const initTimeline = (root) => {
    const timeline = root.querySelector('[data-timeline]');

    if (! (timeline instanceof HTMLElement)) {
        return;
    }

    const items = [...timeline.querySelectorAll('[data-timeline-item]')];

    if (items.length === 0 || reduceMotion()) {
        return;
    }

    let revealed = false;

    safely(async () => {
        const { animate, inView, stagger } = await loadMotion();

        items.forEach((item) => {
            item.style.opacity = '0';
        });

        const reveal = () => {
            if (revealed) {
                return;
            }

            revealed = true;

            animate(
                items,
                { opacity: 1, y: [6, 0] },
                { duration: 0.32, ease: 'easeOut', delay: stagger(0.06) },
            );

            const currentDot = timeline.querySelector('[data-step-state="current"] [data-timeline-dot]');

            if (currentDot) {
                animate(
                    currentDot,
                    { scale: [0.5, 1.2, 1] },
                    { type: 'spring', visualDuration: 0.45, bounce: 0.3 },
                );
            }
        };

        if (supportsViewportDetection()) {
            inView(timeline, reveal, { amount: 0.15 });
            window.setTimeout(reveal, 1500);
        } else {
            reveal();
        }
    });
};

const initNextStep = (root) => {
    const card = root.querySelector('[data-next-step]');

    if (! (card instanceof HTMLElement) || reduceMotion()) {
        return;
    }

    safely(async () => {
        const { animate } = await loadMotion();

        card.style.opacity = '0';

        animate(
            card,
            { opacity: 1, y: [4, 0] },
            { duration: 0.32, ease: 'easeOut', delay: 0.08 },
        );
    });
};

const initStatusPop = (root) => {
    const badges = [...root.querySelectorAll('[data-status-pop]')];

    if (badges.length === 0 || reduceMotion()) {
        return;
    }

    safely(async () => {
        const { animate, inView } = await loadMotion();
        const pop = (badge) => {
            animate(badge, { scale: [1, 1.06, 1] }, { duration: 0.4, ease: 'easeOut' });
        };

        if (supportsViewportDetection()) {
            inView(badges, pop, { amount: 1 });
        } else {
            badges.forEach(pop);
        }
    });
};

const initOrderList = (root) => {
    const list = root.querySelector('[data-order-list]');

    if (! (list instanceof HTMLElement)) {
        return;
    }

    const cards = [...list.querySelectorAll('[data-order-card]')];

    if (cards.length === 0) {
        return;
    }

    const fills = [...list.querySelectorAll('[data-progress-fill]')];

    if (reduceMotion()) {
        fills.forEach((fill) => {
            fill.style.transform = scaleTransform(number(fill.dataset.progress));
        });

        return;
    }

    safely(async () => {
        const { animate, inView, stagger } = await loadMotion();

        cards.forEach((card) => {
            card.style.opacity = '0';
        });

        fills.forEach((fill) => {
            fill.style.transformOrigin = 'left';
            fill.style.transform = scaleTransform(0);
        });

        let revealed = false;

        const reveal = () => {
            if (revealed) {
                return;
            }

            revealed = true;

            animate(
                cards,
                { opacity: 1, y: [10, 0] },
                { duration: 0.35, ease: 'easeOut', delay: stagger(0.04) },
            );

            fills.forEach((fill) => {
                const progress = number(fill.dataset.progress);

                if (progress <= 0) {
                    return;
                }

                animate(
                    fill,
                    { scaleX: progress },
                    { duration: 0.6, ease: 'easeOut', delay: 0.08 },
                );
            });

            cards.forEach((card, index) => {
                const currentDot = card.querySelector('[data-order-dot][data-step-state="current"]');

                if (! currentDot) {
                    return;
                }

                animate(
                    currentDot,
                    { scale: [0.7, 1] },
                    {
                        type: 'spring',
                        visualDuration: 0.3,
                        bounce: 0.25,
                        delay: 0.1 + index * 0.04,
                    },
                );
            });
        };

        if (supportsViewportDetection()) {
            inView(list, reveal, { amount: 0.05 });
            window.setTimeout(reveal, 1500);
        } else {
            reveal();
        }
    });
};

export default function initOrderTracking() {
    const roots = [...document.querySelectorAll(ROOT_SELECTOR)];

    if (roots.length === 0) {
        return;
    }

    roots.forEach((root) => {
        initCopyCode(root);

        if (reduceMotion()) {
            applyFinalProgress(root);

            return;
        }

        initStepper(root);
        initTimeline(root);
        initNextStep(root);
        initStatusPop(root);
        initOrderList(root);
    });
}
