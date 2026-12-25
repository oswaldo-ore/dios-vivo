@extends('layout.template')

@php
    $isMcp = $panel['tab'] === 'mcp';
    $pageTitle = $isMcp ? 'Servidor MCP' : 'Asistente de WhatsApp';
    $pageDescription = $isMcp
        ? 'Conecta aplicaciones y asistentes de inteligencia artificial con las funcionalidades de Dios Vivo mediante el protocolo Model Context Protocol (MCP).'
        : 'Conecta tu cuenta de WhatsApp para permitir que tu asistente reciba y responda mensajes.';
@endphp

@section('page-menu-title', $pageTitle)
@section('content-container-class', 'container-fluid')

@section('content')
    <div class="card">
        <div class="card-header align-items-center py-5">
            <div>
                <h1 class="fs-1 fw-bolder mb-1">{{ $pageTitle }}</h1>
                <p class="text-gray-700 mb-0">{{ $pageDescription }}</p>
            </div>
        </div>

        <div class="card-body">
            <nav class="nav nav-tabs mb-6" aria-label="Integraciones de Dios Vivo">
                <a class="nav-link {{ !$isMcp ? 'active' : '' }}" id="whatsapp-integration-tab"
                    href="{{ route('admin.gateway.whatsapp.index', ['tab' => 'whatsapp']) }}"
                    @unless ($isMcp) aria-current="page" @endunless><i class="fab fa-whatsapp me-2" aria-hidden="true"></i>WhatsApp</a>
                <a class="nav-link {{ $isMcp ? 'active' : '' }}" id="gateway-mcp-tab"
                    href="{{ route('admin.gateway.whatsapp.index', ['tab' => 'mcp']) }}"
                    @if ($isMcp) aria-current="page" @endif>Servidor MCP</a>
            </nav>

            @include($isMcp ? 'admin.gateway.whatsapp.mcp-tab' : 'admin.gateway.whatsapp.whatsapp-tab')
        </div>
    </div>
@endsection
