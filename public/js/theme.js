(() => {
    'use strict';

    const root = document.documentElement;
    const validThemes = ['light', 'dark'];
    const validAccents = ['violet', 'fuchsia', 'ocean', 'emerald', 'blue', 'sky', 'lime', 'amber', 'orange', 'rose', 'slate'];
    const accentNames = {
        violet: 'Morado',
        fuchsia: 'Fucsia',
        ocean: 'Océano',
        emerald: 'Esmeralda',
        blue: 'Azul',
        sky: 'Cielo',
        lime: 'Lima',
        amber: 'Ámbar',
        orange: 'Naranja',
        rose: 'Rosa',
        slate: 'Elegante',
    };
    const themeNames = { light: 'Claro', dark: 'Oscuro' };

    const readChoice = (key, fallback, choices) => {
        try {
            const value = localStorage.getItem(key);
            return choices.includes(value) ? value : fallback;
        } catch (_) {
            return fallback;
        }
    };

    const saveChoice = (key, value) => {
        try { localStorage.setItem(key, value); } catch (_) {}
    };

    const cssValue = name => getComputedStyle(root).getPropertyValue(name).trim();
    window.hpThemeColor = cssValue;

    const refreshCharts = () => {
        if (!window.Chart) return;

        const textColor = cssValue('--hp-muted');
        const gridColor = cssValue('--hp-chart-grid');
        const surfaceColor = cssValue('--hp-surface');
        const accentColor = cssValue('--hp-primary');
        const accentRgb = cssValue('--hp-primary-rgb');

        Chart.defaults.color = textColor;
        Chart.defaults.borderColor = gridColor;

        Object.values(Chart.instances || {}).forEach(chart => {
            chart.options.color = textColor;

            Object.values(chart.options.scales || {}).forEach(scale => {
                scale.grid = { ...(scale.grid || {}), color: gridColor };
                scale.ticks = { ...(scale.ticks || {}), color: textColor };
                scale.border = { ...(scale.border || {}), color: gridColor };
            });

            if (chart.config.type === 'doughnut' || chart.config.type === 'pie') {
                chart.data.datasets.forEach(dataset => { dataset.borderColor = surfaceColor; });
            }

            chart.data.datasets.forEach(dataset => {
                if (!dataset.hpAccent) return;
                dataset.borderColor = accentColor;
                dataset.backgroundColor = chart.config.type === 'line'
                    ? `rgba(${accentRgb}, .14)`
                    : accentColor;
                if (dataset.pointBackgroundColor) dataset.pointBackgroundColor = accentColor;
            });

            chart.update('none');
        });
    };

    const syncControls = () => {
        const currentTheme = root.dataset.hpTheme;
        const currentAccent = root.dataset.hpAccent;

        document.querySelectorAll('[data-hp-theme-value]').forEach(button => {
            const selected = button.dataset.hpThemeValue === currentTheme;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });

        document.querySelectorAll('[data-hp-accent-value]').forEach(button => {
            const selected = button.dataset.hpAccentValue === currentAccent;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });

        const trigger = document.querySelector('.hp-theme-trigger');
        const triggerIcon = trigger?.querySelector('.hp-theme-trigger-icon i');
        const triggerCopy = trigger?.querySelector('.hp-theme-trigger-copy small');
        if (triggerIcon) triggerIcon.className = currentTheme === 'dark' ? 'bi bi-moon-stars-fill' : 'bi bi-palette-fill';
        if (triggerCopy) triggerCopy.textContent = `${themeNames[currentTheme]} · ${accentNames[currentAccent]}`;
    };

    const applyTheme = (theme, accent, persist = true) => {
        root.dataset.hpTheme = validThemes.includes(theme) ? theme : 'light';
        root.dataset.hpAccent = validAccents.includes(accent) ? accent : 'violet';
        root.style.colorScheme = root.dataset.hpTheme;

        if (persist) {
            saveChoice('hp-theme', root.dataset.hpTheme);
            saveChoice('hp-accent', root.dataset.hpAccent);
        }

        syncControls();
        requestAnimationFrame(refreshCharts);
        window.dispatchEvent(new CustomEvent('hp-theme-change', {
            detail: { theme: root.dataset.hpTheme, accent: root.dataset.hpAccent },
        }));
    };

    const init = () => {
        const theme = readChoice('hp-theme', root.dataset.hpTheme || 'light', validThemes);
        const accent = readChoice('hp-accent', root.dataset.hpAccent || 'violet', validAccents);
        applyTheme(theme, accent, false);

        document.querySelectorAll('[data-hp-theme-value]').forEach(button => {
            button.addEventListener('click', () => applyTheme(button.dataset.hpThemeValue, root.dataset.hpAccent));
        });

        document.querySelectorAll('[data-hp-accent-value]').forEach(button => {
            button.addEventListener('click', () => applyTheme(root.dataset.hpTheme, button.dataset.hpAccentValue));
        });

        // Ayudas accesibles y confirmaciones coherentes en todo el panel.
        document.querySelectorAll('[title]').forEach(element => {
            if (window.bootstrap?.Tooltip && !element.closest('.room-card-visual')) {
                bootstrap.Tooltip.getOrCreateInstance(element, { trigger: 'hover focus', delay: { show: 350, hide: 80 } });
            }
        });

        const modalElement = document.getElementById('hpConfirmModal');
        const confirmModal = modalElement && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalElement) : null;
        let pendingForm = null;
        document.querySelectorAll('form[onsubmit*="confirm"]').forEach(form => {
            const source = form.getAttribute('onsubmit') || '';
            const match = source.match(/confirm\(['\"](.+?)['\"]\)/);
            form.dataset.confirm = match?.[1] || '¿Deseas realizar esta acción?';
            form.removeAttribute('onsubmit');
        });
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true' || !confirmModal) return;
            event.preventDefault();
            pendingForm = form;
            document.getElementById('hpConfirmMessage').textContent = form.dataset.confirm;
            confirmModal.show();
        }, true);
        document.getElementById('hpConfirmAccept')?.addEventListener('click', () => {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = 'true';
            confirmModal.hide();
            pendingForm.requestSubmit();
            pendingForm = null;
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
