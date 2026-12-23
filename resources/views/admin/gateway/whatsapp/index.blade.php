@extends('layout.template')

@section('page-menu-title', 'Asistente de WhatsApp')

@section('content')
    <div class="card" id="gateway-whatsapp"
        data-selected="{{ $panel['account_selected'] ? 'true' : 'false' }}"
        data-state="{{ $panel['state'] }}"
        data-pending="{{ $panel['pending'] }}"
        data-start="{{ route('admin.gateway.whatsapp.start', absolute: false) }}"
        data-status="{{ route('admin.gateway.whatsapp.status', absolute: false) }}"
        data-qr="{{ route('admin.gateway.whatsapp.qr', absolute: false) }}"
        data-disconnect="{{ route('admin.gateway.whatsapp.disconnect', absolute: false) }}"
        data-reconnect="{{ route('admin.gateway.whatsapp.reconnect', absolute: false) }}"
        data-password-confirm="{{ route('password.confirm', absolute: false) }}">
        <div class="card-header">
            <h1 class="card-title">Asistente de WhatsApp</h1>
        </div>

        <div class="card-body">
            @php
                $settings = $settings ?? [];
                $activeSettingsTab = $panel['tab'];
                $settingsMessages = [
                    'saved' => 'Configuración guardada.',
                    'conflict' => 'La configuración cambió. Revisa los valores actuales y vuelve a intentarlo.',
                    'invalid' => 'No se pudo guardar la configuración. Revisa los datos.',
                    'unavailable' => 'No se pudo guardar porque el servicio no está disponible.',
                ];
                $settingsStatus = session('gateway_settings_status', '');
            @endphp
            @if (isset($settingsMessages[$settingsStatus ?? '']))
                <p role="{{ $settingsStatus === 'saved' ? 'status' : 'alert' }}"
                    class="{{ $settingsStatus === 'saved' ? 'text-success' : 'text-danger' }} mb-3">
                    {{ $settingsMessages[$settingsStatus] }}
                </p>
            @endif
            <nav class="nav nav-tabs mb-6" aria-label="Administración de Gateway">
                <a class="nav-link {{ $activeSettingsTab === 'whatsapp' ? 'active' : '' }}" id="whatsapp-integration-tab"
                    href="{{ route('admin.gateway.whatsapp.index', ['tab' => 'whatsapp']) }}"
                    @if ($activeSettingsTab === 'whatsapp') aria-current="page" @endif>WhatsApp</a>
                <a class="nav-link {{ $activeSettingsTab === 'mcp' ? 'active' : '' }}" id="gateway-mcp-tab"
                    href="{{ route('admin.gateway.whatsapp.index', ['tab' => 'mcp']) }}"
                    @if ($activeSettingsTab === 'mcp') aria-current="page" @endif>Configuración de MCP</a>
            </nav>

            <div class="tab-content">
                <section class="tab-pane {{ $activeSettingsTab === 'whatsapp' ? 'active' : '' }}" id="whatsapp-integration-panel"
                    aria-labelledby="whatsapp-integration-tab">
                    <dl>
                        <dt>Configuración de Gateway</dt>
                        <dd>{{ $panel['configured'] ? 'Configurada' : 'Sin configurar' }}</dd>
                        <dt>Cuenta del asistente</dt>
                        <dd id="gateway-whatsapp-selection">{{ $panel['account_selected'] ? 'Seleccionada' : 'Sin seleccionar' }}</dd>
                    </dl>
                    @if ($panel['configured'])
                        <form id="gateway-whatsapp-start" method="POST" action="{{ route('admin.gateway.whatsapp.start') }}"
                            @if ($panel['account_selected']) hidden @endif>
                            @csrf
                            <button type="submit" class="btn btn-primary">Iniciar conexión</button>
                        </form>
                        <div id="gateway-whatsapp-controls" @unless ($panel['account_selected']) hidden @endunless>
                            <dl>
                                <dt>Estado de WhatsApp</dt>
                                <dd role="status" id="gateway-whatsapp-state">{{ match ($panel['state']) {
                                    'PROVISIONING' => 'Preparando la cuenta',
                                    'CONNECTED' => 'Conectado',
                                    'CONNECTING' => 'Conectando',
                                    'DISCONNECTED' => 'Desconectado',
                                    default => 'Estado no disponible',
                                } }}</dd>
                            </dl>
                            @if ($panel['state'] === 'UNKNOWN')
                                <p>Si el estado sigue sin estar disponible, revisa la URL y el token de proyecto de Gateway en el servidor.</p>
                            @endif
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-danger" data-operation="disconnect" disabled>Desconectar</button>
                                <button type="button" class="btn btn-primary" data-operation="reconnect" disabled>Reconectar</button>
                            </div>
                            <p class="mt-3 mb-0 text-muted">El código QR para vincular aparece a continuación.</p>
                        </div>
                        <p id="gateway-whatsapp-qr-pending" @if ($panel['account_selected']) hidden @endif>
                            Inicia la conexión para habilitar el código QR.
                        </p>
                        <div id="gateway-whatsapp-qr-controls" @unless ($panel['account_selected']) hidden @endunless>
                            <p>Para vincular el asistente, abre Dispositivos vinculados en WhatsApp y escanea el código.</p>
                            <p id="gateway-whatsapp-qr-status" role="status">{{ $panel['pending'] ? 'Operación pendiente.' : '' }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-primary" data-operation="qr" disabled>Mostrar QR</button>
                                <button type="button" class="btn btn-secondary" data-operation="close" hidden disabled>Cerrar QR</button>
                            </div>
                            <img class="mt-4 mw-100" id="gateway-whatsapp-qr" alt="Código QR de WhatsApp" hidden>
                        </div>
                    @else
                        <p>Configuración de WhatsApp no disponible. Revisa la URL y el token de proyecto de Gateway en el servidor.</p>
                    @endif
                </section>
                <section class="tab-pane {{ $activeSettingsTab === 'mcp' ? 'active' : '' }}" id="gateway-mcp-panel" aria-labelledby="gateway-mcp-tab">
                    @if ($activeSettingsTab === 'mcp')
                        <h2 class="h5">Cómo conectar MCP</h2>
                        <ol>
                            <li>Indica la URL completa de Dios Vivo que Gateway puede alcanzar, por ejemplo <code>https://dios-vivo.example/mcp/dios-vivo</code>.</li>
                            <li>Introduce el token técnico de MCP emitido para esta integración y guarda la configuración.</li>
                        </ol>
                        <p class="text-muted">El token técnico no es el token de proyecto de Gateway. Para usar las herramientas financieras, Gateway también debe enviar el token delegado del usuario.</p>
                    @endif
                    @if (($settings['mcp'] ?? null) !== null)
                        <form method="POST" action="{{ route('admin.gateway.settings.mcp.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="etag" value="{{ $settings['mcp']['etag'] ?? '' }}">
                            <label for="gateway-mcp-url" class="form-label">URL de MCP</label>
                            <input id="gateway-mcp-url" class="form-control mb-3" type="url" name="url" value="{{ $settings['mcp']['url'] ?? '' }}">
                            <p>Credencial técnica: {{ !empty($settings['mcp']['credentialConfigured']) ? 'Configurada' : 'No configurada' }}</p>
                            <label for="gateway-mcp-credential" class="form-label">Nueva credencial técnica</label>
                            <input id="gateway-mcp-credential" class="form-control mb-3" type="password" name="technical_credential" autocomplete="new-password">
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </form>
                    @else
                        @if ($activeSettingsTab === 'mcp')
                            <p>Configuración MCP no disponible. Revisa la URL y el token de proyecto de Gateway en el servidor y comprueba que Gateway admita esta configuración.</p>
                        @endif
                    @endif
                </section>
            </div>

            @if ($panel['configured'] && $activeSettingsTab === 'whatsapp')
                <p role="alert" id="gateway-whatsapp-message" class="text-danger mt-4" hidden></p>
                <noscript>Habilita JavaScript para administrar el asistente.</noscript>
            @endif
        </div>
    </div>
@endsection

@if ($panel['configured'] && $panel['tab'] === 'whatsapp')
    @push('js')
        <script src="{{ asset('js/gateway-whatsapp.js') }}" defer></script>
    @endpush
@endif
