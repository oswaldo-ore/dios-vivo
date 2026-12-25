<section id="gateway-mcp-panel" aria-labelledby="gateway-mcp-tab">
    <section class="mb-6" aria-labelledby="gateway-mcp-how">
        <h2 id="gateway-mcp-how" class="fs-3 fw-bolder mb-3">¿Qué es MCP?</h2>
        <p>Dios Vivo proporciona un servidor MCP que permite a clientes compatibles descubrir y utilizar funcionalidades del sistema mediante herramientas estandarizadas.</p>
        <div class="row g-3 align-items-center">
            <div class="col-12 col-sm">
                <div class="border rounded bg-light p-4">
                    <h3 class="fs-5 fw-bolder mb-1"><i class="fas fa-server text-primary me-2" aria-hidden="true"></i>Dios Vivo · Servidor MCP</h3>
                    <p class="mb-0">Publica las herramientas y verifica los permisos del usuario.</p>
                </div>
            </div>
            <div class="col-12 col-sm-auto text-center">
                <i class="fas fa-exchange-alt text-primary me-1" aria-hidden="true"></i><span class="fw-bold">MCP</span>
            </div>
            <div class="col-12 col-sm">
                <div class="border rounded bg-light p-4">
                    <h3 class="fs-5 fw-bolder mb-1">Clientes compatibles</h3>
                    <p class="mb-0">Aplicaciones y asistentes que consultan el catálogo y ejecutan herramientas directamente en Dios Vivo.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-5 mb-6">
        <section class="col-12 col-lg-6" aria-labelledby="gateway-mcp-endpoint">
            <h2 id="gateway-mcp-endpoint" class="fs-3 fw-bolder mb-3">Información del servidor</h2>
            <dl class="mb-0">
                <dt>Endpoint</dt>
                <dd><code>POST</code> <code class="text-break">{{ url('/mcp/dios-vivo') }}</code></dd>
                <dt>Transporte</dt>
                <dd>Streamable HTTP con mensajes JSON-RPC 2.0.</dd>
                <dt>Versión de protocolo verificada</dt>
                <dd><code>2025-11-25</code>.</dd>
                <dt>Conexión del cliente</dt>
                <dd class="mb-0">Usa una URL alcanzable desde el cliente. Envía <code>Content-Type: application/json</code> y <code>Accept: application/json, text/event-stream</code>. Inicializa con <code>initialize</code> y envía <code>MCP-Protocol-Version</code> con la versión negociada en las solicitudes siguientes.</dd>
            </dl>
        </section>

        <section class="col-12 col-lg-6" aria-labelledby="gateway-mcp-auth">
            <h2 id="gateway-mcp-auth" class="fs-3 fw-bolder mb-3">Autenticación y autorización</h2>
            <p>El servidor exige ambas credenciales, incluso para descubrir herramientas.</p>
            <dl class="mb-0">
                <dt>Token técnico MCP</dt>
                <dd>Autentica la integración en <code class="text-break">X-Gateway-MCP-Token</code>. Envía solo la parte secreta. El token debe estar asociado a la integración registrada en Dios Vivo. <strong>No es el token de proyecto de Gateway.</strong></dd>
                <dt>Token delegado del usuario</dt>
                <dd class="mb-0">Se envía completo mediante <code>Authorization: Bearer</code>. Identifica al usuario y permite que Dios Vivo aplique sus permisos. La sesión web no sustituye este token.</dd>
            </dl>
        </section>
    </div>

    <section class="border-top pt-5 mb-6" aria-labelledby="gateway-mcp-tools">
        <h2 id="gateway-mcp-tools" class="fs-3 fw-bolder mb-3">Herramientas disponibles</h2>
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <h3 class="fs-5 fw-bolder">Consultas financieras</h3>
                <ul class="ps-5 mb-0">
                    <li class="mb-1"><code>get_balance</code>: consulta el saldo y la moneda del libro.</li>
                    <li class="mb-1"><code>list_movements</code>: lista movimientos por intervalo de fechas, con filtros opcionales por categoría y tipo.</li>
                    <li><code>list_categories</code>: lista categorías financieras y sus subcategorías directas.</li>
                </ul>
            </div>
            <div class="col-12 col-lg-6">
                <h3 class="fs-5 fw-bolder">Operaciones de registro</h3>
                <ul class="ps-5 mb-0">
                    <li class="mb-1"><code>create_category</code>: crea una subcategoría de ingreso o egreso sin registrar un movimiento.</li>
                    <li><code>register_movements</code>: registra un lote ordenado de ingresos y egresos con una clave de idempotencia.</li>
                </ul>
            </div>
        </div>
    </section>

    <div class="row g-4 border-top pt-5">
        <section class="col-12 col-lg-6" aria-labelledby="gateway-mcp-clients">
            <h2 id="gateway-mcp-clients" class="fs-3 fw-bolder mb-3">Clientes compatibles</h2>
            <p class="mb-0">Un cliente puede conectarse directamente si soporta MCP sobre Streamable HTTP y permite enviar ambas credenciales. AI Gateway es un ejemplo de consumidor, no un intermediario obligatorio.</p>
        </section>
        <section class="col-12 col-lg-6" aria-labelledby="gateway-mcp-health">
            <h2 id="gateway-mcp-health" class="fs-3 fw-bolder mb-3">Estado del servicio</h2>
            <p class="mb-0">Esta pantalla no verifica la disponibilidad del servidor MCP ni el estado de conexión de un cliente.</p>
        </section>
    </div>
</section>
