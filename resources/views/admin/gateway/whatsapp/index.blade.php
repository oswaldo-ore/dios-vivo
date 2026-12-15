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
            @php
                $settings = $settings ?? [];
                $settingsTab = session('gateway_settings_tab', '');
                $settingsTabs = ['login', 'mcp', 'agent'];
                $activeSettingsTab = in_array($settingsTab, $settingsTabs, true) ? $settingsTab : 'whatsapp';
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
            <ul class="nav nav-tabs mb-6" role="tablist" aria-label="Administración de Gateway">
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $activeSettingsTab === 'login' ? 'active' : '' }}"
                        id="gateway-login-tab" data-bs-toggle="tab" data-bs-target="#gateway-login-panel"
                        role="tab" aria-controls="gateway-login-panel"
                        aria-selected="{{ $activeSettingsTab === 'login' ? 'true' : 'false' }}">Login</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $activeSettingsTab === 'whatsapp' ? 'active' : '' }}"
                        id="whatsapp-integration-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-integration-panel"
                        role="tab" aria-controls="whatsapp-integration-panel"
                        aria-selected="{{ $activeSettingsTab === 'whatsapp' ? 'true' : 'false' }}">WhatsApp</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $activeSettingsTab === 'mcp' ? 'active' : '' }}"
                        id="gateway-mcp-tab" data-bs-toggle="tab" data-bs-target="#gateway-mcp-panel"
                        role="tab" aria-controls="gateway-mcp-panel"
                        aria-selected="{{ $activeSettingsTab === 'mcp' ? 'true' : 'false' }}">MCP</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="gateway-catalog-tab" data-bs-toggle="tab" data-bs-target="#gateway-catalog-panel" role="tab" aria-controls="gateway-catalog-panel" aria-selected="false">Catálogo MCP</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $activeSettingsTab === 'agent' ? 'active' : '' }}"
                        id="gateway-agent-tab" data-bs-toggle="tab" data-bs-target="#gateway-agent-panel"
                        role="tab" aria-controls="gateway-agent-panel"
                        aria-selected="{{ $activeSettingsTab === 'agent' ? 'true' : 'false' }}">Agente</button>
                </li>
            </ul>

            <div class="tab-content">
                <section class="tab-pane {{ $activeSettingsTab === 'login' ? 'active' : '' }}" id="gateway-login-panel" role="tabpanel" aria-labelledby="gateway-login-tab" tabindex="0">
                    @if (($settings['login'] ?? null) !== null)
                        <form method="POST" action="{{ route('admin.gateway.settings.login.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="etag" value="{{ $settings['login']['etag'] ?? '' }}">
                            <label for="gateway-login-url" class="form-label">URL de inicio de sesión</label>
                            <input id="gateway-login-url" class="form-control mb-3" type="url" name="login_url" value="{{ $settings['login']['loginUrl'] ?? '' }}" required>
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </form>
                    @else
                        <p class="mb-0">Configuración de Login no disponible.</p>
                    @endif
                </section>
                <section class="tab-pane {{ $activeSettingsTab === 'whatsapp' ? 'active' : '' }}" id="whatsapp-integration-panel"
                    role="tabpanel" aria-labelledby="whatsapp-integration-tab" tabindex="0">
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
                            <input type="hidden" name="provider" value="evolution">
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
                            <p class="mt-3 mb-0 text-muted">El código QR para vincular aparece a continuación.</p>
                        </div>
                        <p id="gateway-whatsapp-qr-pending" @if ($panel['account_selected']) hidden @endif>
                            Inicia la conexión para habilitar el código QR.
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
                        <p>Configuración de WhatsApp no disponible.</p>
                    @endif
                </section>
                <section class="tab-pane {{ $activeSettingsTab === 'mcp' ? 'active' : '' }}" id="gateway-mcp-panel" role="tabpanel" aria-labelledby="gateway-mcp-tab" tabindex="0">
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
                        <p>Configuración MCP no disponible.</p>
                    @endif
                </section>
                <section class="tab-pane" id="gateway-catalog-panel" role="tabpanel" aria-labelledby="gateway-catalog-tab" tabindex="0">
                    @if (($settings['catalog'] ?? null) !== null)
                        @if (($settings['catalog']['status'] ?? null) === 'not_discovered')
                            <p>Las herramientas MCP aún no están disponibles.</p>
                        @else
                            <p>Estado: {{ $settings['catalog']['status'] ?? 'No disponible' }}</p>
                            @forelse (($settings['catalog']['tools'] ?? []) as $tool)
                                <article class="mb-3">
                                    <h2 class="h5">{{ $tool['name'] ?? '' }}</h2>
                                    <p>{{ $tool['description'] ?? '' }}</p>
                                    <pre><code>{{ json_encode($tool['inputSchema'] ?? null, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                                </article>
                            @empty
                                <p>No hay herramientas disponibles.</p>
                            @endforelse
                        @endif
                    @else
                        <p>Catálogo MCP no disponible.</p>
                    @endif
                </section>
                <section class="tab-pane {{ $activeSettingsTab === 'agent' ? 'active' : '' }}" id="gateway-agent-panel" role="tabpanel" aria-labelledby="gateway-agent-tab" tabindex="0">
                    @if (($settings['agent'] ?? null) !== null)
                        <form method="POST" action="{{ route('admin.gateway.settings.agent.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="etag" value="{{ $settings['agent']['etag'] ?? '' }}">
                            <label for="gateway-agent-name" class="form-label">Nombre</label>
                            <input id="gateway-agent-name" class="form-control mb-3" name="name" value="{{ $settings['agent']['name'] ?? '' }}" required>
                            <label for="gateway-agent-prompt" class="form-label">Prompt del sistema</label>
                            <textarea id="gateway-agent-prompt" class="form-control mb-3" name="prompt" required>{{ $settings['agent']['prompt'] ?? '' }}</textarea>
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </form>
                    @else
                        <p>Configuración del agente no disponible.</p>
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
