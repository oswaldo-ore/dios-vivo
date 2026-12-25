(() => {
    const panel = document.getElementById('gateway-whatsapp');
    const startForm = document.getElementById('gateway-whatsapp-start');
    if (!panel || !startForm) {
        return;
    }

    const startButton = startForm.querySelector('button');
    const status = document.getElementById('gateway-whatsapp-state');
    const connection = document.getElementById('gateway-whatsapp-connection');
    const title = document.getElementById('gateway-whatsapp-title');
    const description = document.getElementById('gateway-whatsapp-description');
    const icon = document.getElementById('gateway-whatsapp-icon');
    const guide = document.getElementById('gateway-whatsapp-guide');
    const message = document.getElementById('gateway-whatsapp-message');
    const qr = document.getElementById('gateway-whatsapp-qr');
    const progress = document.getElementById('gateway-whatsapp-progress');
    const qrStatus = document.getElementById('gateway-whatsapp-qr-status');
    const checked = document.getElementById('gateway-whatsapp-checked');
    const buttons = [...panel.querySelectorAll('[data-operation]')];
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const views = JSON.parse(panel.dataset.views);
    const messages = {
        conflict: 'Gateway no permite esta operación en el estado actual.',
        invalid_request: 'No se pudo validar la solicitud.',
        outcome_unknown: 'Gateway no confirmó la operación. Vuelve a consultar el estado antes de intentarlo otra vez.',
        account_not_selected: 'No se encontró una cuenta vinculada a esta integración.',
        not_configured: 'La integración con Gateway no está configurada.',
        gateway_invalid_response: 'No se pudo verificar la respuesta de Gateway. Vuelve a consultar.',
        rate_limited: 'Espera un momento antes de volver a consultar.',
    };
    const failureMessage = 'No se pudo completar la operación de WhatsApp.';
    const imagePattern = /^data:image\/png;base64,[A-Za-z0-9+/]+={0,2}$/;

    let selected = panel.dataset.selected === 'true';
    const validState = (value) => value !== 'UNSELECTED' && Object.hasOwn(views, value);
    let state = validState(panel.dataset.state) ? panel.dataset.state : 'UNKNOWN';
    let busy = null;
    let requestController;
    let active = true;
    let version = 0;
    let watching = null;
    let deadlineTimer;
    let pollTimer;
    let qrNotice = '';
    let requestedQr = false;
    let lastChecked = checked.textContent;

    function needsStatusCheck() {
        return selected && watching === null && (state === 'UNKNOWN' || state === 'PROVISIONING');
    }

    function canOperate(operation) {
        if (!active) {
            return false;
        }
        if (operation === 'close') {
            return watching === 'qr' || busy === 'qr';
        }
        if (busy) {
            return false;
        }
        if (operation === 'status' || operation === 'start') {
            return operation === 'status' ? selected && watching !== null : !selected;
        }
        if (operation === 'check') {
            return needsStatusCheck();
        }
        if (!selected || watching !== null || state === 'UNKNOWN' || state === 'PROVISIONING') {
            return false;
        }
        return operation === 'disconnect'
            ? state === 'CONNECTED'
            : operation === 'qr' && ['DISCONNECTED', 'CONNECTING'].includes(state);
    }

    function updateControls() {
        const linking = !qr.hidden;
        const showGuide = !selected || linking || ['DISCONNECTED', 'CONNECTING'].includes(state);
        const [label, tone, heading, detail] = views[!selected ? 'UNSELECTED' : linking ? 'CONNECTING' : state];
        setText(status, label);
        status.className = `gateway-whatsapp-badge badge badge-light-${tone}`;
        setText(title, linking ? 'Escanea el código QR' : heading);
        setText(description, linking ? 'Usa WhatsApp en tu teléfono y sigue los pasos de vinculación.' : detail);
        guide.hidden = !showGuide;
        connection.classList.toggle('col-lg-7', showGuide);
        icon.hidden = linking;
        icon.firstElementChild.className = `symbol-label bg-light-${tone === 'secondary' ? 'primary' : tone}`;
        startForm.hidden = selected;
        startButton.disabled = !canOperate('start');
        checked.hidden = lastChecked === '';
        setText(checked, lastChecked);
        updateProgress(linking);
        for (const button of buttons) {
            const operation = button.dataset.operation;
            button.disabled = !canOperate(operation);
            if (operation === 'check') {
                button.hidden = !needsStatusCheck();
            } else if (operation === 'close') {
                button.hidden = button.disabled;
                setText(button, linking ? 'Cerrar QR' : 'Cancelar espera');
            } else if (operation === 'qr') {
                button.hidden = !selected || linking || !['DISCONNECTED', 'CONNECTING'].includes(state);
                setText(button, requestedQr ? 'Solicitar nuevo QR' : state === 'CONNECTING' ? 'Mostrar QR' : 'Conectar WhatsApp');
            } else {
                button.hidden = !selected || linking || state !== 'CONNECTED';
            }
        }
    }

    function setText(element, text) {
        if (element.textContent !== text) {
            element.textContent = text;
        }
    }

    function updateProgress(linking) {
        const waiting = busy !== null || watching !== null;
        const text = qrNotice || {
            start: 'Preparando la cuenta…',
            qr: 'Solicitando código QR…',
            check: 'Consultando el estado…',
            disconnect: 'Solicitando la desconexión…',
        }[busy] || (linking ? 'Esperando confirmación de WhatsApp…' : '');
        setText(qrStatus, text);
        progress.hidden = text === '';
        progress.firstElementChild.hidden = !waiting;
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
        if (['status', 'qr', 'check'].includes(busy)) {
            requestController.abort();
        }
        if (watching === 'disconnect') {
            state = 'UNKNOWN';
        }
        stopWatching();
        qrNotice = notice;
        if (active) {
            updateControls();
        }
    }

    function watch(operation, image = null) {
        if (document.hidden) {
            if (operation !== 'qr') {
                state = 'UNKNOWN';
            }
            qrNotice = 'Se detuvo la espera. Puedes continuar desde el panel.';
            return;
        }
        watching = operation;
        if (image !== null) {
            qr.src = image;
            qr.hidden = false;
        }
        deadlineTimer = window.setTimeout(() => {
            cancelWatching(operation === 'qr'
                ? 'No se confirmó la conexión durante la espera. Puedes solicitar otro código.'
                : 'Terminó la espera. Vuelve a consultar el estado.');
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

    function updateStatus(nextState) {
        const keepQr = ['DISCONNECTED', 'CONNECTING'].includes(nextState);
        if ((watching === 'qr' && !keepQr) || (watching === 'disconnect' && nextState === 'DISCONNECTED')) {
            stopWatching();
        }
        state = nextState;
        if (nextState === 'CONNECTED') {
            requestedQr = false;
        }
    }

    function handleQrResult(result) {
        const outcomes = ['qr_available', 'pending', 'already_open', 'success', 'already_connected', 'already_connecting'];
        if (!outcomes.includes(result?.outcome) || !(result.image === null
            || (typeof result.image === 'string' && imagePattern.test(result.image)))) {
            throw new Error(failureMessage);
        }
        if (result.outcome === 'already_connected' || result.outcome === 'already_connecting') {
            updateStatus(result.outcome === 'already_connected' ? 'CONNECTED' : 'CONNECTING');
            return;
        }
        if (result.image !== null) {
            watch('qr', result.image);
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
        const readStatus = operation === 'status' || operation === 'check';
        let requestQrAfterStart = false;
        let publicMessage = failureMessage;
        let qrProviderFailure = false;
        if (operation === 'qr') {
            requestedQr = true;
        }
        busy = operation;
        requestController = new AbortController();
        if (operation !== 'status') {
            stopWatching();
            showMessage('');
        }
        updateControls();

        try {
            const response = await fetch(panel.dataset[readStatus ? 'status' : operation], {
                method: readStatus ? 'GET' : 'POST',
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
                qrProviderFailure = operation === 'qr' && response.status === 502 && json?.code === 'gateway_unavailable';
                publicMessage = Object.hasOwn(messages, json?.code) ? messages[json.code] :
                    qrProviderFailure ? 'No se pudo obtener el código QR. Puedes solicitarlo de nuevo.' :
                        'No pudimos verificar la operación con Gateway. Comprueba la configuración o vuelve a consultar.';
                throw new Error(failureMessage);
            }
            const result = json?.data;
            if (operation === 'start' || readStatus) {
                if (!result || result.state === 'UNKNOWN' || !validState(result.state)) {
                    throw new Error(failureMessage);
                }
                if (operation === 'start') {
                    selected = true;
                    requestQrAfterStart = ['CONNECTING', 'DISCONNECTED'].includes(result.state);
                }
                lastChecked = `Última verificación: ${new Date().toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'})}`;
                updateStatus(result.state);
            } else if (operation === 'disconnect') {
                if (!['disconnecting', 'already_disconnected'].includes(result?.outcome)) {
                    throw new Error(failureMessage);
                }
                if (result.outcome === 'already_disconnected') {
                    updateStatus('DISCONNECTED');
                } else {
                    qrNotice = 'Consultando el estado de la desconexión…';
                    watch('disconnect');
                }
            } else {
                handleQrResult(result);
            }
        } catch {
            if (!current()) {
                return;
            }
            stopWatching();
            if (operation === 'start') {
                startButton.textContent = 'Consultar o iniciar conexión';
            } else if (!qrProviderFailure) {
                // Verify the account again before offering another mutation.
                state = 'UNKNOWN';
            }
            if (readStatus) {
                lastChecked = 'No se pudo completar la última verificación.';
            }
            showMessage(publicMessage);
        } finally {
            busy = null;
            requestController = undefined;
            if (active) {
                updateControls();
            }
            if (current() && operation === 'status') {
                schedulePoll();
            }
            if (current() && requestQrAfterStart && !document.hidden) {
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
            } else if (operation === 'disconnect') {
                if (window.confirm('¿Desconectar el asistente de WhatsApp?')) {
                    operate(operation, {confirmed: true});
                }
            } else {
                operate(operation);
            }
        });
    }

    updateControls();
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && (watching !== null || busy === 'qr' || busy === 'check')) {
            cancelWatching('Se detuvo la espera. Puedes continuar desde el panel.');
        }
    });
    window.addEventListener('pagehide', () => {
        active = false;
        cancelWatching('');
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            active = true;
            state = 'UNKNOWN';
            lastChecked = '';
            updateControls();
        }
    });
})();
