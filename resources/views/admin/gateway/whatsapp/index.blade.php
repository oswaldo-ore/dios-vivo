@extends('layout.template')

@section('page-menu-title', 'Asistente de WhatsApp')

@section('content')
    <div class="card" id="gateway-whatsapp"
        data-selected="{{ $panel['account_selected'] ? 'true' : 'false' }}"
        data-start="{{ route('admin.gateway.whatsapp.start', absolute: false) }}"
        data-status="{{ route('admin.gateway.whatsapp.status', absolute: false) }}"
        data-qr="{{ route('admin.gateway.whatsapp.qr', absolute: false) }}"
        data-renew="{{ route('admin.gateway.whatsapp.qr.renew', absolute: false) }}"
        data-disconnect="{{ route('admin.gateway.whatsapp.disconnect', absolute: false) }}"
        data-reconnect="{{ route('admin.gateway.whatsapp.reconnect', absolute: false) }}"
        data-password-confirm="{{ route('password.confirm', absolute: false) }}">
        <div class="card-header">
            <h1 class="card-title">Asistente de WhatsApp</h1>
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs mb-6" role="tablist" aria-label="Administración de WhatsApp">
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $panel['configured'] ? '' : 'active' }}"
                        id="whatsapp-integration-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-integration-panel"
                        role="tab" aria-controls="whatsapp-integration-panel"
                        aria-selected="{{ $panel['configured'] ? 'false' : 'true' }}">Integración</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $panel['configured'] ? 'active' : '' }}"
                        id="whatsapp-connection-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-connection-panel"
                        role="tab" aria-controls="whatsapp-connection-panel"
                        aria-selected="{{ $panel['configured'] ? 'true' : 'false' }}">Conexión</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="whatsapp-qr-tab" data-bs-toggle="tab"
                        data-bs-target="#whatsapp-qr-panel" role="tab" aria-controls="whatsapp-qr-panel"
                        aria-selected="false">Código QR</button>
                </li>
            </ul>

            <div class="tab-content">
                <section class="tab-pane {{ $panel['configured'] ? '' : 'active' }}" id="whatsapp-integration-panel"
                    role="tabpanel" aria-labelledby="whatsapp-integration-tab" tabindex="0">
                    <dl>
                        <dt>Configuración de Gateway</dt>
                        <dd>{{ $panel['configured'] ? 'Configurada' : 'Sin configurar' }}</dd>
                        <dt>Cuenta del asistente</dt>
                        <dd id="gateway-whatsapp-selection">{{ $panel['account_selected'] ? 'Seleccionada' : 'Sin seleccionar' }}</dd>
                    </dl>
                    <p class="text-muted mb-0">Consulta la pestaña Conexión para ver si WhatsApp está conectado.</p>
                </section>

                <section class="tab-pane {{ $panel['configured'] ? 'active' : '' }}" id="whatsapp-connection-panel"
                    role="tabpanel" aria-labelledby="whatsapp-connection-tab" tabindex="0">
                    @if ($panel['configured'])
                        <form id="gateway-whatsapp-start" method="POST" action="{{ route('admin.gateway.whatsapp.start') }}"
                            @if ($panel['account_selected']) hidden @endif>
                            @csrf
                            <label for="gateway-whatsapp-provider" class="form-label">Proveedor</label>
                            <select id="gateway-whatsapp-provider" class="form-select mb-3" name="provider" required>
                                <option value="" selected disabled>Selecciona un proveedor</option>
                                <option value="evolution">Evolution</option>
                            </select>
                            <label for="gateway-whatsapp-phone" class="form-label">Teléfono del asistente (E.164)</label>
                            <input id="gateway-whatsapp-phone" class="form-control mb-3" name="phone_e164"
                                type="tel" autocomplete="off" pattern="\+[1-9][0-9]{7,14}" placeholder="+12025550123" required>
                            <button type="submit" class="btn btn-primary">Iniciar conexión</button>
                        </form>

                        <div id="gateway-whatsapp-controls" @unless ($panel['account_selected']) hidden @endunless>
                            <dl>
                                <dt>Proveedor de la cuenta</dt>
                                <dd id="gateway-whatsapp-provider-label">{{ $panel['account_selected'] ? 'Consultando proveedor.' : 'Sin seleccionar' }}</dd>
                                <dt>Estado de WhatsApp</dt>
                                <dd role="status" id="gateway-whatsapp-state">Consultando estado…</dd>
                            </dl>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-danger" data-operation="disconnect" disabled>Desconectar</button>
                                <button type="button" class="btn btn-primary" data-operation="reconnect" disabled>Reconectar</button>
                            </div>
                            <p class="mt-3 mb-0 text-muted">Para vincular WhatsApp, abre la pestaña Código QR.</p>
                        </div>
                    @else
                        <p class="mb-0">Configura la integración antes de iniciar una conexión.</p>
                    @endif
                </section>

                <section class="tab-pane" id="whatsapp-qr-panel" role="tabpanel" aria-labelledby="whatsapp-qr-tab" tabindex="0">
                    @if ($panel['configured'])
                        <p id="gateway-whatsapp-qr-pending" @if ($panel['account_selected']) hidden @endif>
                            Inicia la conexión en la pestaña Conexión para habilitar el código QR.
                        </p>
                        <div id="gateway-whatsapp-qr-controls" @unless ($panel['account_selected']) hidden @endunless>
                            <p>Para vincular el asistente, abre Dispositivos vinculados en WhatsApp y escanea el código.</p>
                            <p id="gateway-whatsapp-qr-status" role="status"></p>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-primary" data-operation="qr" hidden disabled>Mostrar QR</button>
                                <button type="button" class="btn btn-secondary" data-operation="renew" hidden disabled>Renovar QR</button>
                            </div>
                            <img class="mt-4 mw-100" id="gateway-whatsapp-qr" alt="Código QR de WhatsApp" hidden>
                        </div>
                    @else
                        <p class="mb-0">Configura la integración antes de solicitar un código QR.</p>
                    @endif
                </section>
            </div>

            @if ($panel['configured'])
                <p role="alert" id="gateway-whatsapp-message" class="text-danger mt-4" hidden></p>
                <noscript>Habilita JavaScript para administrar el asistente.</noscript>
            @endif
        </div>
    </div>
@endsection

@if ($panel['configured'])
    @push('js')
        <script src="{{ asset('js/gateway-whatsapp.js') }}" defer></script>
    @endpush
@endif
