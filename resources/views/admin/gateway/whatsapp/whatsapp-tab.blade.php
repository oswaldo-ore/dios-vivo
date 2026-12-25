@push('css')
    <link href="{{ asset('css/gateway-whatsapp.css') }}" rel="stylesheet">
@endpush

@if ($panel['configured'])
    @push('js')
        <script src="{{ asset('js/gateway-whatsapp.js') }}" defer></script>
    @endpush
@endif

@php
    $connectionViews = [
        'UNSELECTED' => ['Sin vincular', 'secondary', 'Conecta tu WhatsApp', 'Registra la cuenta del asistente y vincula tu teléfono.'],
        'PROVISIONING' => ['En proceso', 'warning', 'Preparando la cuenta', 'Consulta el estado cuando Gateway termine de preparar la cuenta.'],
        'CONNECTED' => ['Conectado', 'success', 'WhatsApp conectado', 'El dispositivo está vinculado. Para cambiar de número, desconecta y vuelve a conectar.'],
        'CONNECTING' => ['En proceso', 'warning', 'Vinculación en proceso', 'Solicita el código QR para continuar desde tu teléfono.'],
        'DISCONNECTED' => ['Desconectado', 'warning', 'Vuelve a vincular tu WhatsApp', 'Conecta tu teléfono para reactivar la cuenta del asistente.'],
        'UNKNOWN' => ['Estado no disponible', 'danger', 'No se pudo consultar la cuenta', 'Comprueba que la configuración de Gateway corresponda al proyecto de esta cuenta.'],
    ];
    $connectionState = $panel['account_selected'] ? $panel['state'] : 'UNSELECTED';
    [$connectionLabel, $connectionTone, $connectionHeading, $connectionDetail] = $connectionViews[$connectionState];
    $canRequestQr = in_array($connectionState, ['CONNECTING', 'DISCONNECTED'], true);
    $showGuide = $connectionState === 'UNSELECTED' || $canRequestQr;
    $showStatusCheck = in_array($connectionState, ['UNKNOWN', 'PROVISIONING'], true);
    $verified = $panel['account_selected'] && $connectionState !== 'UNKNOWN';
@endphp

<section id="whatsapp-integration-panel" aria-labelledby="whatsapp-integration-tab">
    <div id="gateway-whatsapp"
        data-selected="{{ $panel['account_selected'] ? 'true' : 'false' }}"
        data-state="{{ $panel['state'] }}"
        data-views="{{ json_encode($connectionViews, JSON_THROW_ON_ERROR) }}"
        data-start="{{ route('admin.gateway.whatsapp.start', absolute: false) }}"
        data-status="{{ route('admin.gateway.whatsapp.status', absolute: false) }}"
        data-qr="{{ route('admin.gateway.whatsapp.qr', absolute: false) }}"
        data-disconnect="{{ route('admin.gateway.whatsapp.disconnect', absolute: false) }}"
        data-password-confirm="{{ route('password.confirm', absolute: false) }}">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-4 mb-5">
            <dl class="d-flex flex-wrap align-items-center gap-2 mb-0">
                <dt class="text-muted">Configuración local de Gateway</dt>
                <dd class="gateway-whatsapp-badge mb-0 badge {{ $panel['configured'] ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $panel['configured'] ? 'Configurado' : 'Sin configurar' }}</dd>
            </dl>
            <span id="gateway-whatsapp-state" class="gateway-whatsapp-badge badge badge-light-{{ $connectionTone }}" role="status" aria-label="Estado de WhatsApp">{{ $panel['configured'] ? $connectionLabel : 'No configurado' }}</span>
        </div>
        @if ($panel['configured'])
            <div class="row g-4">
                <div @class(['col-lg-7' => $showGuide]) id="gateway-whatsapp-connection">
                    <section class="gateway-whatsapp-surface border rounded p-4 p-md-5 text-center h-100" aria-labelledby="gateway-whatsapp-title">
                        <span id="gateway-whatsapp-icon" class="symbol symbol-50px mb-3" aria-hidden="true">
                            <span class="symbol-label bg-light-{{ $connectionTone === 'secondary' ? 'primary' : $connectionTone }}"><i class="fab fa-whatsapp fs-1 text-primary"></i></span>
                        </span>
                        <h2 id="gateway-whatsapp-title" class="fs-3 fw-bolder mb-2">{{ $connectionHeading }}</h2>
                        <p id="gateway-whatsapp-description" class="text-muted mb-4">{{ $connectionDetail }}</p>
                        <img class="gateway-whatsapp-qr rounded p-3 mb-4 w-250px mw-100" id="gateway-whatsapp-qr" width="250" height="250" alt="Código QR para vincular WhatsApp" hidden>
                        <p id="gateway-whatsapp-progress" class="mb-3" hidden>
                            <span class="spinner-border spinner-border-sm align-middle me-2" aria-hidden="true"></span>
                            <span id="gateway-whatsapp-qr-status" role="status"></span>
                        </p>
                        <p id="gateway-whatsapp-checked" class="text-muted fs-7 mb-3" @unless ($verified) hidden @endunless>{{ $verified ? 'Estado verificado al abrir el panel.' : '' }}</p>
                        <p role="alert" id="gateway-whatsapp-message" class="gateway-whatsapp-alert alert alert-danger text-start mb-3" hidden></p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <form id="gateway-whatsapp-start" method="POST" action="{{ route('admin.gateway.whatsapp.start') }}" @if ($panel['account_selected']) hidden @endif>
                                @csrf
                                <button type="submit" class="btn btn-primary">Conectar WhatsApp</button>
                            </form>
                            <button type="button" class="btn btn-primary" @unless ($canRequestQr) hidden disabled @endunless data-operation="qr">{{ $connectionState === 'CONNECTING' ? 'Mostrar QR' : 'Conectar WhatsApp' }}</button>
                            <button type="button" class="btn btn-light" @unless ($showStatusCheck) hidden disabled @endunless data-operation="check">Volver a consultar</button>
                            <button type="button" class="btn btn-danger" @unless ($connectionState === 'CONNECTED') hidden disabled @endunless data-operation="disconnect">Desconectar</button>
                            <button type="button" class="btn btn-light" data-operation="close" hidden disabled>Cerrar QR</button>
                        </div>
                    </section>
                </div>
                <div class="col-lg-5" id="gateway-whatsapp-guide" @unless ($showGuide) hidden @endunless>
                    <section class="gateway-whatsapp-surface border rounded p-4 p-md-5 h-100" aria-labelledby="gateway-whatsapp-guide-title">
                        <h2 id="gateway-whatsapp-guide-title" class="fs-4 fw-bolder mb-4">Cómo vincular</h2>
                        <ol class="list-unstyled mb-0">
                            @foreach (['Abre WhatsApp en tu teléfono.', 'Entra en Dispositivos vinculados.', 'Selecciona Vincular un dispositivo.', 'Escanea el código QR mostrado.'] as $instruction)
                                <li class="d-flex align-items-center gap-3 mb-3">
                                    <span class="symbol symbol-30px symbol-circle" aria-hidden="true"><span class="symbol-label bg-white text-gray-900 fw-bold">{{ $loop->iteration }}</span></span>
                                    <span>{{ $instruction }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                </div>
            </div>
            <noscript>Habilita JavaScript para administrar el asistente.</noscript>
        @else
            <div class="gateway-whatsapp-alert alert alert-warning mb-0" role="status">
                <h2 class="fs-5 fw-bolder">Configuración de WhatsApp no disponible.</h2>
                <p class="mb-0">Pide al administrador que revise la configuración de Gateway antes de conectar WhatsApp.</p>
            </div>
        @endif
    </div>
</section>
