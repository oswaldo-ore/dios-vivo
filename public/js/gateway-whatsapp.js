(() => {
    const panel = document.getElementById('gateway-whatsapp');
    if (!panel) {
        return;
    }

    const startForm = document.getElementById('gateway-whatsapp-start');
    const controls = document.getElementById('gateway-whatsapp-controls');
    const selection = document.getElementById('gateway-whatsapp-selection');
    const providerLabel = document.getElementById('gateway-whatsapp-provider-label');
    const status = document.getElementById('gateway-whatsapp-state');
    const message = document.getElementById('gateway-whatsapp-message');
    const qr = document.getElementById('gateway-whatsapp-qr');
    const qrControls = document.getElementById('gateway-whatsapp-qr-controls');
    const qrPending = document.getElementById('gateway-whatsapp-qr-pending');
    const qrStatus = document.getElementById('gateway-whatsapp-qr-status');
    const buttons = [...panel.querySelectorAll('[data-operation]')];
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const providerLabels = {evolution: 'Evolution'};
    const stateLabels = {
        CONNECTED: 'Conectado',
        CONNECTING: 'Conectando',
        DISCONNECTED: 'Desconectado',
        UNKNOWN: 'Estado no disponible',
    };
    const messages = {
        conflict: 'Gateway no permite esta operación en el estado actual.',
        invalid_request: 'Comprueba los datos antes de continuar.',
        outcome_unknown: 'Gateway no confirmó la operación. Consulta el estado antes de volver a operar.',
        stale_state: 'El estado cambió. Revísalo antes de confirmar otra operación.',
        busy: 'Hay una operación en curso. Espera a que termine.',
    };

    let selected = panel.dataset.selected === 'true';
    let state = 'UNKNOWN';
    let generation = null;
    let connectionMethod = null;
    let busy = false;
    let qrExpiryTimer;

    function updateControls() {
        startForm.hidden = selected;
        startForm.querySelector('button').disabled = busy;
        controls.hidden = !selected;
        qrControls.hidden = !selected;
        qrPending.hidden = selected;

        let qrMessage = '';
        if (state === 'CONNECTED') {
            qrMessage = 'WhatsApp ya está conectado. No hace falta escanear un código.';
        } else if (state === 'UNKNOWN') {
            qrMessage = 'El código estará disponible cuando Gateway confirme el estado de la cuenta.';
        } else if (connectionMethod !== 'qr') {
            qrMessage = 'El proveedor no requiere un código QR.';
        }
        if (qrStatus.textContent !== qrMessage) {
            qrStatus.textContent = qrMessage;
        }

        const unavailable = busy || generation === null || state === 'UNKNOWN';
        for (const button of buttons) {
            const operation = button.dataset.operation;
            const requiresQr = isQrOperation(operation);
            button.hidden = requiresQr && connectionMethod !== 'qr';
            button.disabled = unavailable || button.hidden || (operation === 'reconnect' && state !== 'DISCONNECTED')
                || (requiresQr && state === 'CONNECTED')
                || (operation === 'disconnect' && state === 'DISCONNECTED');
        }
    }

    function isQrOperation(operation) {
        return operation === 'qr' || operation === 'renew';
    }

    function clearQr() {
        window.clearTimeout(qrExpiryTimer);
        qr.removeAttribute('src');
        qr.hidden = true;
    }

    function showQr(result) {
        clearQr();
        if (result.expires_at !== null) {
            const remaining = Date.parse(result.expires_at) - Date.now();
            if (!Number.isFinite(remaining) || remaining <= 0) {
                showMessage('El código QR venció. Renueva el código para continuar.');
                return;
            }
            qrExpiryTimer = window.setTimeout(clearQr, Math.min(remaining, 2147483647));
        }
        qr.src = result.image;
        qr.hidden = false;
    }

    function updateStatus(result) {
        state = Object.hasOwn(stateLabels, result.state) ? result.state : 'UNKNOWN';
        const previousGeneration = generation;
        generation = Number.isSafeInteger(result.generation) ? result.generation : null;
        if (status.textContent !== stateLabels[state]) {
            status.textContent = stateLabels[state];
        }
        if (generation !== previousGeneration || state === 'CONNECTED' || state === 'UNKNOWN') {
            clearQr();
        }
    }

    function updateAccount(result) {
        providerLabel.textContent = Object.hasOwn(providerLabels, result.provider)
            ? providerLabels[result.provider]
            : 'Proveedor no disponible';
        connectionMethod = result.connection_method ?? null;
        if (connectionMethod !== 'qr') {
            clearQr();
        }
        updateStatus(result);
    }

    function statusUnavailable() {
        connectionMethod = null;
        updateStatus({state: 'UNKNOWN'});
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = !text;
    }

    async function request(operation, body) {
        const response = await fetch(panel.dataset[operation], {
            method: operation === 'status' ? 'GET' : 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        if (response.status === 423) {
            window.location.assign(panel.dataset.passwordConfirm);
            return null;
        }
        const json = await response.json().catch(() => ({}));
        if (!response.ok) {
            const text = Object.hasOwn(messages, json.code) ? messages[json.code] : 'No se pudo completar la operación de WhatsApp.';
            return {error: text};
        }
        return json.data;
    }

    async function operate(operation, body) {
        if (busy || (isQrOperation(operation) && connectionMethod !== 'qr')) {
            return;
        }
        busy = true;
        updateControls();
        if (['renew', 'disconnect', 'reconnect'].includes(operation)) {
            clearQr();
        }
        if (operation !== 'status') {
            showMessage('');
        }
        try {
            const result = await request(operation, body);
            if (result === null) {
                return;
            }
            if (result.error) {
                if (operation === 'status') {
                    statusUnavailable();
                } else {
                    showMessage(result.error);
                }
                return;
            }
            if (isQrOperation(operation)) {
                updateStatus({state: result.state, generation});
                if (state !== 'CONNECTED' && state !== 'UNKNOWN') {
                    showQr(result);
                }
                return;
            }
            if (operation === 'start') {
                selected = true;
                selection.textContent = 'Seleccionada';
                startForm.reset();
            }
            if (operation === 'start' || operation === 'status') {
                updateAccount(result);
            } else {
                updateStatus(result);
            }
        } catch {
            if (operation === 'status') {
                statusUnavailable();
            } else {
                showMessage('No se pudo completar la operación de WhatsApp.');
            }
        } finally {
            busy = false;
            updateControls();
        }
    }

    startForm.addEventListener('submit', (event) => {
        event.preventDefault();
        operate('start', {
            provider: startForm.elements.provider.value,
            phone_e164: startForm.elements.phone_e164.value,
        });
    });
    for (const button of buttons) {
        button.addEventListener('click', () => {
            const operation = button.dataset.operation;
            if (operation === 'disconnect' || operation === 'reconnect') {
                const prompt = operation === 'disconnect'
                    ? '¿Desconectar el asistente de WhatsApp?'
                    : '¿Reconectar el asistente de WhatsApp?';
                if (window.confirm(prompt)) {
                    operate(operation, {confirmed: true, expected_generation: generation});
                }
                return;
            }
            operate(operation);
        });
    }

    updateControls();
    const poll = () => {
        if (selected) {
            operate('status');
        }
    };
    poll();
    window.setInterval(poll, 5000);
    window.addEventListener('pagehide', () => {
        startForm.reset();
        clearQr();
    });
})();
