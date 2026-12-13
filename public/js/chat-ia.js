(function () {
    'use strict';

    const U = window.IAUtil;
    const R = window.IA?.rutas?.chat;
    if (!R?.enviar) return;

    function init() {
        const page = document.getElementById('chatPage');
        const fab = document.getElementById('iaFab');
        const floating = document.getElementById('iaChatFloat');

        if (page) {
            create(page, false);
            if (fab) fab.style.display = 'none';
        }

        if (fab && floating) {
            let instance;
            fab.onclick = () => {
                const open = floating.hidden;
                floating.hidden = !open;
                fab.classList.toggle('open', open);
                if (open && !instance) instance = create(floating, true);
                if (instance && open) instance.focus();
            };
        }
    }

    // También funciona cuando el script se inserta después de cargar el DOM.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, {once: true});
    } else {
        init();
    }

    function create(container, isFloating) {
        container.classList.add('iac');
        container.innerHTML = '<div class="iac-head"><div><i class="bi bi-stars"></i> Chat IA <small>Asistente de Hospedaje Pro</small></div><div><button class="iac-btn iac-new" type="button" title="Nueva conversación"><i class="bi bi-arrow-clockwise"></i></button>'
            + (isFloating ? '<button class="iac-btn iac-close" type="button" title="Cerrar"><i class="bi bi-x-lg"></i></button>' : '')
            + '</div></div><div class="iac-msgs"></div><div class="iac-sugs"></div><div class="iac-input"><input maxlength="500" placeholder="Escribe tu pregunta…"><button class="iac-send" type="button"><i class="bi bi-send-fill"></i></button></div>';

        const messages = container.querySelector('.iac-msgs');
        const suggestionsBox = container.querySelector('.iac-sugs');
        const input = container.querySelector('input');
        const send = container.querySelector('.iac-send');
        let ready = !R.estado;
        let busy = false;

        const add = (role, html) => {
            const item = document.createElement('div');
            item.className = 'iac-msg ' + (role === 'user' ? 'me' : 'bot');
            item.innerHTML = '<div class="iac-bubble">' + html + '</div>';
            messages.appendChild(item);
            messages.scrollTop = messages.scrollHeight;
            return item;
        };

        // Texto del asistente: escapa HTML y convierte **negrita** y `código`.
        const rich = (text) => U.esc(String(text)).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/`([^`]+)`/g, '<code>$1</code>');

        const suggestions = (items) => {
            suggestionsBox.innerHTML = (items || []).map(item => '<button type="button" class="iac-sug">' + U.esc(item) + '</button>').join('');
            suggestionsBox.querySelectorAll('button').forEach(button => {
                button.onclick = () => sendText(button.textContent);
            });
        };

        async function loadState() {
            if (!R.estado) {
                add('bot', '¡Hola! Puedo ayudarte a consultar la plataforma.');
                return;
            }

            const state = await U.get(R.estado).catch(() => ({}));
            ready = state.listo !== false;
            messages.innerHTML = '';

            if (state.historial?.length) {
                state.historial.forEach(turn => add(turn.role === 'user' ? 'user' : 'bot', turn.role === 'user' ? U.esc(turn.content) : rich(turn.content)));
            } else {
                add('bot', ready
                    ? '¡Hola! Pregúntame por reservas, habitaciones, ingresos o cómo usar el sistema.'
                    : 'Configura la IA en Asistente IA para comenzar.');
            }

            if (!state.historial?.length) suggestions(state.sugerencias);
        }

        async function sendText(value) {
            const text = (value || '').trim();
            if (!text || busy) return;
            if (!ready) {
                add('bot', 'Configura la IA en <a href="/asistente">Asistente IA</a>.');
                return;
            }

            busy = true;
            input.value = '';
            suggestionsBox.innerHTML = '';
            add('user', U.esc(text));
            const waiting = add('bot', '<span class="iac-typing"><i></i><i></i><i></i></span>');

            const response = await U.post(R.enviar, R.legacy ? {pregunta: text} : {mensaje: text});
            waiting.remove();
            add('bot', rich(response.texto || response.answer || response.message || 'No se pudo responder.'));
            busy = false;
        }

        send.onclick = () => sendText(input.value);
        input.onkeydown = event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                sendText(input.value);
            }
        };

        container.querySelector('.iac-new').onclick = async () => {
            if (R.limpiar) await U.post(R.limpiar, {});
            await loadState();
        };

        const close = container.querySelector('.iac-close');
        if (close) {
            close.onclick = () => {
                document.getElementById('iaChatFloat').hidden = true;
                document.getElementById('iaFab').classList.remove('open');
            };
        }

        loadState();
        return {focus: () => input.focus()};
    }
})();
