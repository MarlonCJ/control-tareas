document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    initSidebar();
    initThemePresets();
    initKanbanBoard(csrfToken);
    initTrafficLights(csrfToken);
});

function initSidebar() {
    const shell = document.querySelector('[data-app-shell]');
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const openBtn = document.querySelector('[data-sidebar-open]');
    const closeBtn = document.querySelector('[data-sidebar-close]');
    const collapseBtn = document.querySelector('[data-sidebar-collapse]');

    if (!shell || !sidebar) {
        return;
    }

    const storageKey = 'control_tareas.sidebar_collapsed';
    if (window.localStorage.getItem(storageKey) === '1') {
        shell.classList.add('sidebar-collapsed');
    }

    collapseBtn?.addEventListener('click', () => {
        const collapsed = shell.classList.toggle('sidebar-collapsed');
        window.localStorage.setItem(storageKey, collapsed ? '1' : '0');
    });

    const openMobile = () => {
        sidebar.classList.remove('-translate-x-full');
        overlay?.classList.remove('hidden');
    };

    const closeMobile = () => {
        sidebar.classList.add('-translate-x-full');
        overlay?.classList.add('hidden');
    };

    openBtn?.addEventListener('click', openMobile);
    closeBtn?.addEventListener('click', closeMobile);
    overlay?.addEventListener('click', closeMobile);
}

function initThemePresets() {
    const buttons = document.querySelectorAll('[data-theme-preset]');
    if (buttons.length === 0) {
        return;
    }

    const primaryInput = document.getElementById('primary_color');
    const accentInput = document.getElementById('accent_color');
    const sidebarBgInput = document.getElementById('sidebar_bg_color');
    const sidebarTextInput = document.getElementById('sidebar_text_color');

    const applyLivePreview = () => {
        const root = document.documentElement;
        if (primaryInput) root.style.setProperty('--app-primary', primaryInput.value);
        if (accentInput) root.style.setProperty('--app-accent', accentInput.value);
        if (sidebarBgInput) root.style.setProperty('--app-sidebar-bg', sidebarBgInput.value);
        if (sidebarTextInput) root.style.setProperty('--app-sidebar-text', sidebarTextInput.value);
    };

    [primaryInput, accentInput, sidebarBgInput, sidebarTextInput].forEach((input) => {
        input?.addEventListener('input', applyLivePreview);
    });

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                const preset = JSON.parse(btn.getAttribute('data-theme-preset') || '{}');
                if (primaryInput && preset.primary) primaryInput.value = preset.primary;
                if (accentInput && preset.accent) accentInput.value = preset.accent;
                if (sidebarBgInput && preset.sidebarBg) sidebarBgInput.value = preset.sidebarBg;
                if (sidebarTextInput && preset.sidebarText) sidebarTextInput.value = preset.sidebarText;
                applyLivePreview();
            } catch {
                // Ignore invalid preset JSON
            }
        });
    });
}

function initKanbanBoard(csrfToken) {
    const board = document.querySelector('[data-kanban-board]');
    if (!board) {
        return;
    }

    let draggedCard = null;

    board.querySelectorAll('[data-kanban-card]').forEach((card) => {
        card.addEventListener('dragstart', () => {
            draggedCard = card;
            card.classList.add('opacity-50');
        });

        card.addEventListener('dragend', () => {
            card.classList.remove('opacity-50');
            draggedCard = null;
        });
    });

    board.querySelectorAll('[data-kanban-column]').forEach((column) => {
        column.addEventListener('dragover', (event) => {
            event.preventDefault();
            column.classList.add('ring-2', 'ring-slate-400');
        });

        column.addEventListener('dragleave', () => {
            column.classList.remove('ring-2', 'ring-slate-400');
        });

        column.addEventListener('drop', async (event) => {
            event.preventDefault();
            column.classList.remove('ring-2', 'ring-slate-400');

            if (!draggedCard) {
                return;
            }

            const newStatus = column.getAttribute('data-status');
            const statusUrl = draggedCard.getAttribute('data-status-url');

            if (!newStatus || !statusUrl) {
                return;
            }

            try {
                const response = await fetch(statusUrl, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ status: newStatus }),
                });

                if (response.ok) {
                    window.location.reload();
                }
            } catch (error) {
                console.error('Error al actualizar estado Kanban:', error);
            }
        });
    });
}

function initTrafficLights(csrfToken) {
    const badges = Array.from(document.querySelectorAll('[data-traffic-light]'));
    if (badges.length === 0) {
        return;
    }

    const colorThemes = {
        green: {
            box: ['bg-emerald-50', 'border-emerald-200', 'text-emerald-800'],
            dot: 'bg-emerald-500',
            label: 'En tiempo',
        },
        orange: {
            box: ['bg-amber-50', 'border-amber-200', 'text-amber-800'],
            dot: 'bg-amber-500',
            label: 'Atención',
        },
        red: {
            box: ['bg-rose-50', 'border-rose-200', 'text-rose-800'],
            dot: 'bg-rose-500',
            label: 'Crítico',
        },
        expired: {
            box: ['bg-rose-100', 'border-rose-300', 'text-rose-900'],
            dot: 'bg-rose-600',
            label: 'Vencido',
        },
    };

    const allBoxClasses = Object.values(colorThemes).flatMap((t) => t.box);
    const allDotClasses = Object.values(colorThemes).map((t) => t.dot);

    const formatCountdown = (seconds) => {
        const hrs = Math.floor(seconds / 3600);
        const mins = Math.floor((seconds % 3600) / 60);
        const secs = seconds % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
    };

    const tick = () => {
        const nowMs = Date.now();

        badges.forEach(async (el) => {
            if (el.dataset.expiredSubmitted === '1') {
                return;
            }

            const startMs = Date.parse(el.dataset.startIso || '');
            const endMs = Date.parse(el.dataset.endIso || '');
            const greenMin = Number(el.dataset.greenMin || 50);
            const orangeMin = Number(el.dataset.orangeMin || 20);

            if (Number.isNaN(startMs) || Number.isNaN(endMs) || endMs <= startMs) {
                return;
            }

            const totalSeconds = Math.max(1, Math.floor((endMs - startMs) / 1000));
            const remainingSeconds = Math.floor((endMs - nowMs) / 1000);

            const dotEl = el.querySelector('[data-tl-dot]');
            const labelEl = el.querySelector('[data-tl-label]');
            const countdownEl = el.querySelector('[data-tl-countdown]');

            let stateKey = 'green';
            if (remainingSeconds <= 0) {
                stateKey = 'expired';
            } else {
                const percent = (Math.min(remainingSeconds, totalSeconds) / totalSeconds) * 100;
                if (percent > greenMin) {
                    stateKey = 'green';
                } else if (percent >= orangeMin) {
                    stateKey = 'orange';
                } else {
                    stateKey = 'red';
                }
            }

            const theme = colorThemes[stateKey];
            el.classList.remove(...allBoxClasses);
            el.classList.add(...theme.box);

            if (dotEl) {
                dotEl.classList.remove(...allDotClasses);
                dotEl.classList.add(theme.dot);
            }
            if (labelEl) {
                labelEl.textContent = theme.label;
            }
            if (countdownEl) {
                countdownEl.textContent = remainingSeconds <= 0 ? '00:00' : formatCountdown(remainingSeconds);
            }

            if (remainingSeconds <= 0 && el.dataset.expireUrl) {
                el.dataset.expiredSubmitted = '1';
                try {
                    const response = await fetch(el.dataset.expireUrl, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ status: 'incomplete' }),
                    });

                    if (response.ok) {
                        window.location.reload();
                    }
                } catch (error) {
                    console.error('Error al cerrar tarea vencida:', error);
                }
            }
        });
    };

    tick();
    window.setInterval(tick, 1000);
}
