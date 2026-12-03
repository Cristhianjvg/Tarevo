@extends('layouts.app')

@section('title', 'Instalaciones')

@section('content')
    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Gestión de instalaciones</h1>
            <p class="sw-page-subtitle">Instalaciones registradas y su responsable.</p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="swOpenModal('crearInstalacion')">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Agregar instalación</span>
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="sw-alert sw-alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="sw-alert sw-alert-error">{{ session('error') }}</div>
    @endif

    <section class="sw-card sw-list-card">
        <div class="sw-list-toolbar">
            <div class="sw-list-meta">
                <span class="sw-list-count">{{ $instalaciones->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Instalación</th>
                        <th>Responsable</th>
                        <th>Descripción</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($instalaciones as $instalacion)
                        <tr>
                            <td>
                                <div class="sw-text-stack">
                                    <span class="sw-table-title">{{ $instalacion->nombre }}</span>
                                    @if ($instalacion->direccion)
                                        <span class="sw-table-subtitle">{{ $instalacion->direccion }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $instalacion->responsable->nombre }}</td>
                            <td>
                                <span class="sw-text-ellipsis" title="{{ $instalacion->descripcion }}">{{ $instalacion->descripcion ?? '—' }}</span>
                            </td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    <button type="button" class="sw-bico sw-bico-edit" title="Editar" aria-label="Editar"
                                            data-action="{{ route('instalaciones.update', $instalacion) }}"
                                            data-id="{{ $instalacion->id }}"
                                            data-nombre="{{ $instalacion->nombre }}"
                                            data-direccion="{{ $instalacion->direccion }}"
                                            data-descripcion="{{ $instalacion->descripcion }}"
                                            data-user-id="{{ $instalacion->user_id }}"
                                            onclick="abrirEditarInstalacion(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="sw-bico sw-bico-delete" title="Eliminar" aria-label="Eliminar"
                                            data-action="{{ route('instalaciones.destroy', $instalacion) }}"
                                            data-nombre="{{ $instalacion->nombre }}"
                                            onclick="abrirEliminarInstalacion(this)">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-building" aria-hidden="true"></i>
                                    No hay instalaciones registradas.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $instalaciones->links() }}
        </div>
    </section>

    @include('instalaciones.partials.crear-modal')
    @include('instalaciones.partials.editar-modal')
    @include('instalaciones.partials.eliminar-modal')

    @push('scripts')
        <script>
            function abrirEditarInstalacion(btn) {
                document.getElementById('editarInstalacionForm').action = btn.dataset.action;
                document.getElementById('edit_inst_id').value = btn.dataset.id;
                document.getElementById('edit_inst_nombre').value = btn.dataset.nombre;
                document.getElementById('edit_inst_direccion').value = btn.dataset.direccion;
                document.getElementById('edit_inst_descripcion').value = btn.dataset.descripcion;
                document.getElementById('edit_inst_user_id').value = btn.dataset.userId;
                swOpenModal('editarInstalacion');
            }

            function abrirEliminarInstalacion(btn) {
                document.getElementById('eliminarInstalacionForm').action = btn.dataset.action;
                document.getElementById('eliminarInstalacionNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarInstalacion');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ old('_modal') === 'editar' ? 'editarInstalacion' : 'crearInstalacion' }}');
                });
            </script>
        @endpush
    @endif
@endsection
