@extends('layouts.app')

@section('title', 'Tipos de tarea')

@section('content')
    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Gestión de tipos de tarea</h1>
            <p class="sw-page-subtitle">Categorías con las que se clasifican las tareas.</p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="swOpenModal('crearTipoTarea')">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Agregar tipo de tarea</span>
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
                <span class="sw-list-count">{{ $tiposTarea->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="sw-text-center">Tareas</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tiposTarea as $tipoTarea)
                        <tr>
                            <td><span class="sw-table-title">{{ $tipoTarea->nombre }}</span></td>
                            <td>
                                <span class="sw-text-ellipsis" title="{{ $tipoTarea->descripcion }}">{{ $tipoTarea->descripcion ?? '—' }}</span>
                            </td>
                            <td class="sw-text-center">{{ $tipoTarea->tareas_count }}</td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    <button type="button" class="sw-bico sw-bico-edit" title="Editar" aria-label="Editar"
                                            data-action="{{ route('tipos-tarea.update', $tipoTarea) }}"
                                            data-id="{{ $tipoTarea->id }}"
                                            data-nombre="{{ $tipoTarea->nombre }}"
                                            data-descripcion="{{ $tipoTarea->descripcion }}"
                                            onclick="abrirEditarTipoTarea(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="sw-bico sw-bico-delete" title="Eliminar" aria-label="Eliminar"
                                            data-action="{{ route('tipos-tarea.destroy', $tipoTarea) }}"
                                            data-nombre="{{ $tipoTarea->nombre }}"
                                            onclick="abrirEliminarTipoTarea(this)">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-tags" aria-hidden="true"></i>
                                    No hay tipos de tarea registrados.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $tiposTarea->links() }}
        </div>
    </section>

    @include('tipos-tarea.partials.crear-modal')
    @include('tipos-tarea.partials.editar-modal')
    @include('tipos-tarea.partials.eliminar-modal')

    @push('scripts')
        <script>
            function abrirEditarTipoTarea(btn) {
                document.getElementById('editarTipoTareaForm').action = btn.dataset.action;
                document.getElementById('edit_tipo_id').value = btn.dataset.id;
                document.getElementById('edit_tipo_nombre').value = btn.dataset.nombre;
                document.getElementById('edit_tipo_descripcion').value = btn.dataset.descripcion;
                swOpenModal('editarTipoTarea');
            }

            function abrirEliminarTipoTarea(btn) {
                document.getElementById('eliminarTipoTareaForm').action = btn.dataset.action;
                document.getElementById('eliminarTipoTareaNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarTipoTarea');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ old('_modal') === 'editar' ? 'editarTipoTarea' : 'crearTipoTarea' }}');
                });
            </script>
        @endpush
    @endif
@endsection
