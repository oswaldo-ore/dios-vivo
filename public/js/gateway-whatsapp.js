(() => {
    const panel = document.getElementById('gateway-whatsapp');
    const startForm = document.getElementById('gateway-whatsapp-start');
    if (!panel || !startForm) {
        return;
    }

    const startButton = startForm.querySelector('button');
    const controls = document.getElementById('gateway-whatsapp-controls');
    const selection = document.getElementById('gateway-whatsapp-selection');
    const status = document.getElementById('gateway-whatsapp-state');
    const message = document.getElementById('gateway-whatsapp-message');
    const qr = document.getElementById('gateway-whatsapp-qr');
    const qrControls = document.getElementById('gateway-whatsapp-qr-controls');
    const qrPending = document.getElementById('gateway-whatsapp-qr-pending');
    const qrStatus = document.getElementById('gateway-whatsapp-qr-status');
    const buttons = [...panel.querySelectorAll('[data-operation]')];
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const labels = {
        PROVISIONING: 'Preparando la cuenta',
        CONNECTED: 'Conectado',
        CONNECTING: 'Conectando',
        DISCONNECTED: 'Desconectado',
        UNKNOWN: 'Estado no disponible',
    };
    const messages = {
        conflict: 'Gateway no permite esta operación en el estado actual.',
        invalid_request: 'No se pudo validar la solicitud.',
        outcome_unknown: 'Gateway no confirmó la operación. No vuelvas a iniciarla mientras esté pendiente.',
        busy: 'Hay una operación en curso. Espera a que termine.',
    };
    const failureMessage = 'No se pudo completar la operación de WhatsApp.';
    const imagePattern = /^data:image\/png;base64,[A-Za-z0-9+/]+={0,2}$/;
    const pendingOperations = [null, 'disconnect', 'reconnect', 'qr'];

    let selected = panel.dataset.selected === 'true';
    let state = Object.hasOwn(labels, panel.dataset.state) ? panel.dataset.state : 'UNKNOWN';
    let pending = pendingOperations.includes(panel.dataset.pending) ? panel.dataset.pending : null;
    let busy = null;
    let requestController;
    let active = true;
    let version = 0;
    let watching = null;
    let deadlineTimer;
    let pollTimer;
    let qrNotice = '';

    function canOperate(operation) {
        if (!active) {
            return false;
        }
        if (operation === 'close') {
            return watching !== null || (busy === 'qr' && qrNotice === '');
        }
        if (busy) {
            return false;
        }
        if (operation === 'status' || operation === 'start') {
            return operation === 'status' ? selected && watching !== null : !selected;
        }
        if (!selected || state === 'UNKNOWN' || state === 'PROVISIONING') {
            return false;
        }
        // The server distinguishes acknowledged reconnects from uncertain ones before issuing QR.
        if (pending && !(operation === 'qr' && pending === 'reconnect')) {
            return false;
        }
        return operation === 'reconnect' ? state === 'DISCONNECTED' : (
            operation === 'disconnect' ? state !== 'DISCONNECTED' : operation === 'qr' && state !== 'CONNECTED'
        );
    }

    function updateControls() {
        startForm.hidden = selected;
        startButton.disabled = !canOperate('start');
        controls.hidden = !selected;
        qrControls.hidden = !selected;
        qrPending.hidden = selected;
        if (status.textContent !== labels[state]) {
            status.textContent = labels[state];
        }

        let text = qrNotice;
        if (busy === 'qr' && !text) {
            text = 'Solicitando código QR…';
        } else if (state === 'UNKNOWN') {
            text = 'Vuelve al panel para consultar el estado de la cuenta.';
        } else if (pending && pending !== 'reconnect') {
            text = watching ? 'Consultando el estado sin repetir la operación.' : 'Operación pendiente. Vuelve al panel para consultar el estado.';
        } else if (state === 'CONNECTED') {
            text = 'WhatsApp ya está conectado.';
        } else if (state === 'PROVISIONING') {
            text = 'Espera a que Gateway prepare la cuenta.';
        } else if (pending === 'reconnect' && !text) {
            text = 'Reconexión pendiente. Puedes consultar si el código QR ya está disponible.';
        }
        if (qrStatus.textContent !== text) {
            qrStatus.textContent = text;
        }
        for (const button of buttons) {
            button.disabled = !canOperate(button.dataset.operation);
            if (button.dataset.operation === 'close') {
                button.hidden = button.disabled;
            }
        }
    }

    function stopWatching() {
        window.clearTimeout(deadlineTimer);
        window.clearTimeout(pollTimer);
        watching = null;
        qr.removeAttribute('src');
        qr.hidden = true;
        qrNotice = '';
    }

    function cancelWatching(notice) {
        version++;
        if (busy === 'status' || busy === 'qr') {
            requestController.abort();
        }
        stopWatching();
        qrNotice = notice;
        updateControls();
    }

    function watch(operation, image = null) {
        watching = operation;
        if (image !== null) {
            qr.src = image;
            qr.hidden = false;
        }
        deadlineTimer = window.setTimeout(() => {
            cancelWatching(operation === 'qr'
                ? 'El código dejó de mostrarse. Puedes solicitar otro.'
                : 'Terminó la espera. Vuelve al panel para consultar el estado.');
        }, 60_000);
        schedulePoll();
    }

    function schedulePoll() {
        window.clearTimeout(pollTimer);
        if (active && watching !== null) {
            const scheduled = version;
            pollTimer = window.setTimeout(() => {
                if (scheduled === version) {
                    operate('status');
                }
            }, 5000);
        }
    }

    function updateStatus(nextState, nextPending) {
        const keepQr = (nextState === state || (state === 'DISCONNECTED' && nextState === 'CONNECTING'))
            && ['DISCONNECTED', 'CONNECTING'].includes(nextState)
            && [null, 'reconnect'].includes(nextPending);
        if ((watching === 'qr' && !keepQr)
            || (watching === 'disconnect' && nextState === 'DISCONNECTED')
            || (watching === 'reconnect' && ['CONNECTING', 'CONNECTED'].includes(nextState))) {
            stopWatching();
        }
        state = nextState;
        pending = nextPending;
    }

    function handleConnectionResult(operation, result) {
        const outcomes = ['qr_available', 'pending', 'already_open', 'success', 'already_connected', 'already_connecting'];
        if (!outcomes.includes(result?.outcome) || !(result.image === null
            || (typeof result.image === 'string' && imagePattern.test(result.image)))) {
            throw new Error(failureMessage);
        }
        if (result.outcome === 'already_connected' || result.outcome === 'already_connecting') {
            updateStatus(result.outcome === 'already_connected' ? 'CONNECTED' : 'CONNECTING', null);
            return;
        }
        if (operation === 'reconnect') {
            pending = 'reconnect';
        }
        if (result.image !== null) {
            watch('qr', result.image);
        } else if (operation === 'reconnect') {
            qrNotice = 'Consultando el estado de la reconexión…';
            watch('reconnect');
        } else {
            qrNotice = 'Gateway todavía no ha entregado un código QR. Puedes solicitarlo otra vez.';
        }
    }

    function close() {
        cancelWatching('Se cerró el código QR o se detuvo la espera.');
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = !text;
    }

    async function operate(operation, body) {
        if (!canOperate(operation)) {
            return;
        }
        const started = version;
        const current = () => active && started === version;
        let requestQrAfterStart = false;
        busy = operation;
        requestController = new AbortController();
        if (operation !== 'status') {
            stopWatching();
            showMessage('');
        }
        updateControls();

        try {
            const response = await fetch(panel.dataset[operation], {
                method: operation === 'status' ? 'GET' : 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                signal: requestController.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: body === undefined ? undefined : JSON.stringify(body),
            });
            if (!current()) {
                return;
            }
            if (response.status === 423) {
                stopWatching();
                active = false;
                window.location.assign(panel.dataset.passwordConfirm);
                return;
            }
            const json = await response.json();
            if (!current()) {
                return;
            }
            if (!response.ok) {
                throw new Error(Object.hasOwn(messages, json?.code) ? messages[json.code] : failureMessage);
            }
            const result = json?.data;
            if (operation === 'start' || operation === 'status') {
                const nextPending = operation === 'status' ? result?.pending : null;
                if (!result || result.state === 'UNKNOWN' || !Object.hasOwn(labels, result.state)
                    || !pendingOperations.includes(nextPending)) {
                    throw new Error(failureMessage);
                }
                if (operation === 'start') {
                    selected = true;
                    selection.textContent = 'Seleccionada';
                    requestQrAfterStart = ['CONNECTING', 'DISCONNECTED'].includes(result.state);
                }
                updateStatus(result.state, nextPending);
            } else if (operation === 'disconnect') {
                if (!['disconnecting', 'already_disconnected'].includes(result?.outcome)) {
                    throw new Error(failureMessage);
                }
                if (result.outcome === 'already_disconnected') {
                    updateStatus('DISCONNECTED', null);
                } else {
                    pending = 'disconnect';
                    qrNotice = 'Consultando el estado de la desconexión…';
                    watch('disconnect');
                }
            } else {
                handleConnectionResult(operation, result);
            }
        } catch (error) {
            if (!current()) {
                return;
            }
            stopWatching();
            if (operation === 'start') {
                startButton.textContent = 'Consultar o iniciar conexión';
            } else {
                // A reloaded panel can verify the outcome without replaying the operation.
                state = 'UNKNOWN';
            }
            if (operation !== 'status') {
                showMessage(error instanceof Error && Object.values(messages).includes(error.message) ? error.message : failureMessage);
            }
        } finally {
            busy = null;
            requestController = undefined;
            updateControls();
            if (current() && operation === 'status') {
                schedulePoll();
            }
            if (current() && requestQrAfterStart) {
                operate('qr');
            }
        }
    }

    startForm.addEventListener('submit', (event) => {
        event.preventDefault();
        operate('start');
    });
    for (const button of buttons) {
        button.addEventListener('click', () => {
            const operation = button.dataset.operation;
            if (!canOperate(operation)) {
                return;
            }
            if (operation === 'close') {
                close();
            } else if (operation === 'disconnect' || operation === 'reconnect') {
                const prompt = operation === 'disconnect'
                    ? '¿Desconectar el asistente de WhatsApp?'
                    : '¿Reconectar el asistente de WhatsApp?';
                if (window.confirm(prompt)) {
                    operate(operation, {confirmed: true});
                }
            } else {
                operate(operation);
            }
        });
    }

    updateControls();
    window.addEventListener('pagehide', () => {
        active = false;
        cancelWatching('');
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            active = true;
            state = 'UNKNOWN';
            updateControls();
        }
    });
})();
