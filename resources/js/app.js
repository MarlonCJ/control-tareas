document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    initSidebar();
    initThemePresets();
    initKanbanBoard(csrfToken);
    initTrafficLights(csrfToken);
    initAlarmCenter(csrfToken);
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


function initAlarmCenter(csrfToken) {
    const root = document.querySelector('[data-alarm-center]');
    if (!root) {
        return;
    }

    const pollUrl = root.dataset.pollUrl;
    const readAllUrl = root.dataset.readAllUrl;
    const testUrl = root.dataset.testUrl;
    const swUrl = root.dataset.swUrl || '/sw.js';

    const toggleBtn = root.querySelector('[data-alarm-toggle]');
    const panel = root.querySelector('[data-alarm-panel]');
    const badge = root.querySelector('[data-alarm-badge]');
    const listEl = root.querySelector('[data-alarm-list]');
    const statusEl = root.querySelector('[data-alarm-permission-status]');
    const enableOsBtn = root.querySelector('[data-alarm-enable-os]');
    const soundToggle = root.querySelector('[data-alarm-sound-toggle]');
    const readAllBtn = root.querySelector('[data-alarm-read-all]');
    const testBtn = root.querySelector('[data-alarm-test]');

    const soundKey = 'control_tareas.alarm_sound';
    if (soundToggle) {
        const saved = window.localStorage.getItem(soundKey);
        soundToggle.checked = saved === null ? true : saved === '1';
        soundToggle.addEventListener('change', () => {
            window.localStorage.setItem(soundKey, soundToggle.checked ? '1' : '0');
        });
    }

    let swRegistration = null;
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(swUrl).then((reg) => {
            swRegistration = reg;
        }).catch(() => {});
    }

    const updatePermissionUI = () => {
        if (!('Notification' in window)) {
            if (statusEl) statusEl.textContent = 'Tu navegador no soporta alertas de escritorio.';
            enableOsBtn?.classList.add('hidden');
            return;
        }

        const perm = Notification.permission;
        if (perm === 'granted') {
            if (statusEl) statusEl.textContent = 'Alertas de Windows activadas';
            enableOsBtn?.classList.add('hidden');
        } else if (perm === 'denied') {
            if (statusEl) statusEl.textContent = 'Bloqueadas en el navegador (permite en candado URL)';
            enableOsBtn?.classList.add('hidden');
        } else {
            if (statusEl) statusEl.textContent = 'Activa las alertas para recibir avisos en Windows';
            enableOsBtn?.classList.remove('hidden');
        }
    };

    updatePermissionUI();

    enableOsBtn?.addEventListener('click', async () => {
        if (!('Notification' in window)) return;
        await Notification.requestPermission();
        updatePermissionUI();
    });

    toggleBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        panel?.classList.toggle('hidden');
    });

    document.addEventListener('click', (e) => {
        if (panel && !panel.classList.contains('hidden') && !root.contains(e.target)) {
            panel.classList.add('hidden');
        }
    });

    const playAlarmTone = (type) => {
        if (soundToggle && !soundToggle.checked) {
            return;
        }
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();

            const playBeep = (freq, startOffset, duration) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = type === 'time_critical' || type === 'task_incomplete' ? 'triangle' : 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + startOffset);
                gain.gain.setValueAtTime(0.001, ctx.currentTime + startOffset);
                gain.gain.exponentialRampToValueAtTime(0.18, ctx.currentTime + startOffset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + startOffset + duration);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + startOffset);
                osc.stop(ctx.currentTime + startOffset + duration);
            };

            const totalSeconds = 5;
            const pulseInterval = 0.5;
            const pulseCount = Math.floor(totalSeconds / pulseInterval);

            let freqA = 880;
            let freqB = 660;
            if (type === 'task_completed') {
                freqA = 587.33;
                freqB = 783.99;
            } else if (type === 'time_warning') {
                freqA = 740;
                freqB = 587.33;
            } else if (type === 'task_started') {
                freqA = 659.25;
                freqB = 880;
            }

            for (let i = 0; i < pulseCount; i++) {
                const freq = i % 2 === 0 ? freqA : freqB;
                playBeep(freq, i * pulseInterval, 0.32);
            }
        } catch {
            // Audio blocked before user interaction
        }
    };

    const showOsNotification = async (item) => {
        playAlarmTone(item.type);

        if ('Notification' in window && Notification.permission === 'granted') {
            const options = {
                body: item.body,
                tag: `task-alarm-${item.id}`,
                requireInteraction: item.type === 'time_critical' || item.type === 'task_incomplete',
                data: { url: item.action_url || '/dashboard' },
            };

            try {
                if (swRegistration && swRegistration.showNotification) {
                    await swRegistration.showNotification(item.title, options);
                    return;
                }
                const notif = new Notification(item.title, options);
                notif.onclick = () => {
                    window.focus();
                    if (item.action_url) {
                        window.location.href = item.action_url;
                    }
                    notif.close();
                };
            } catch {
                // Fallback ignored
            }
        }
    };

    const typeDotClass = (type) => {
        switch (type) {
            case 'task_completed': return 'bg-emerald-500';
            case 'time_warning': return 'bg-amber-500';
            case 'time_critical':
            case 'task_incomplete': return 'bg-rose-600';
            default: return 'bg-indigo-600';
        }
    };

    const renderList = (recent, unreadCount) => {
        if (badge) {
            if (unreadCount > 0) {
                badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        if (!listEl) return;
        listEl.innerHTML = '';

        if (!recent || recent.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'p-4 text-xs text-slate-400 text-center';
            empty.textContent = 'Sin notificaciones recientes.';
            listEl.appendChild(empty);
            return;
        }

        recent.forEach((item) => {
            const link = document.createElement('a');
            link.href = item.action_url || '#';
            link.className = `block px-4 py-3 hover:bg-slate-50 transition ${item.read ? 'opacity-70' : 'bg-indigo-50/30'}`;

            const row = document.createElement('div');
            row.className = 'flex items-start gap-2.5';

            const dot = document.createElement('span');
            dot.className = `mt-1.5 h-2 w-2 rounded-full shrink-0 ${typeDotClass(item.type)}`;

            const content = document.createElement('div');
            content.className = 'min-w-0 flex-1';

            const title = document.createElement('p');
            title.className = 'text-xs font-semibold text-slate-900';
            title.textContent = item.title;

            const body = document.createElement('p');
            body.className = 'text-xs text-slate-600 mt-0.5';
            body.textContent = item.body;

            const time = document.createElement('p');
            time.className = 'text-[10px] text-slate-400 mt-1';
            time.textContent = item.time_ago || '';

            content.appendChild(title);
            content.appendChild(body);
            content.appendChild(time);
            row.appendChild(dot);
            row.appendChild(content);
            link.appendChild(row);

            link.addEventListener('click', () => {
                fetch(`/notifications/${item.id}/read`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    keepalive: true,
                }).catch(() => {});
            });

            listEl.appendChild(link);
        });
    };

    const poll = async () => {
        if (!pollUrl) return;
        try {
            const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            renderList(data.recent || [], Number(data.unread_count || 0));

            if (Array.isArray(data.dispatch)) {
                for (const item of data.dispatch) {
                    await showOsNotification(item);
                }
            }
        } catch {
            // Silent retry on next interval
        }
    };

    readAllBtn?.addEventListener('click', async () => {
        if (!readAllUrl) return;
        await fetch(readAllUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        poll();
    });

    testBtn?.addEventListener('click', async () => {
        if ('Notification' in window && Notification.permission === 'default') {
            await Notification.requestPermission();
            updatePermissionUI();
        }
        if (!testUrl) return;
        const res = await fetch(testUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        if (res.ok) {
            await poll();
        }
    });

    poll();
    window.setInterval(poll, 15000);
}
