@extends('layouts.app')

@section('title', 'Personal')

@section('content')
    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Gestión del personal</h1>
            <p class="sw-page-subtitle">Personas que trabajan en las instalaciones. Solo algunas tienen usuario para entrar al sistema.</p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="swOpenModal('crearPersonal')">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                <span>Agregar persona</span>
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
                <span class="sw-list-count">{{ $personal->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Teléfono</th>
                        <th>Usuario</th>
                        <th class="sw-text-center">Estado</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($personal as $persona)
                        <tr>
                            <td>
                                <div class="sw-text-stack">
                                    <span class="sw-table-title">{{ $persona->nombre }}</span>
                                    <span class="sw-table-subtitle">{{ $persona->cargo ?? 'Sin cargo' }}</span>
                                </div>
                            </td>
                            <td>{{ $persona->telefono ?? '—' }}</td>
                            <td>
                                @if (isset($cuentasPorPersona[$persona->id]))
                                    <span class="sw-badge sw-badge-info">{{ $cuentasPorPersona[$persona->id] }}</span>
                                @else
                                    <span class="sw-table-subtitle">Sin usuario</span>
                                @endif
                            </td>
                            <td class="sw-text-center">
                                <span class="sw-badge {{ $persona->activo ? 'sw-badge-success' : 'sw-badge-secondary' }}">
                                    {{ $persona->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    <button type="button" class="sw-bico sw-bico-edit" title="Editar" aria-label="Editar"
                                            data-action="{{ route('personal.update', $persona) }}"
                                            data-id="{{ $persona->id }}"
                                            data-nombre="{{ $persona->nombre }}"
                                            data-cargo="{{ $persona->cargo }}"
                                            data-telefono="{{ $persona->telefono }}"
                                            data-activo="{{ $persona->activo ? '1' : '0' }}"
                                            onclick="abrirEditarPersonal(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    @unless (isset($cuentasPorPersona[$persona->id]))
                                        <button type="button" class="sw-bico sw-bico-delete" title="Eliminar" aria-label="Eliminar"
                                                data-action="{{ route('personal.destroy', $persona) }}"
                                                data-nombre="{{ $persona->nombre }}"
                                                onclick="abrirEliminarPersonal(this)">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                                    No hay personal registrado.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $personal->links() }}
        </div>
    </section>

    @include('personal.partials.crear-modal')
    @include('personal.partials.editar-modal')
    @include('personal.partials.eliminar-modal')

    @push('scripts')
        <script>
            function abrirEditarPersonal(btn) {
                document.getElementById('editarPersonalForm').action = btn.dataset.action;
                document.getElementById('edit_personal_id').value = btn.dataset.id;
                document.getElementById('edit_nombre').value = btn.dataset.nombre;
                document.getElementById('edit_cargo').value = btn.dataset.cargo || '';
                document.getElementById('edit_telefono').value = btn.dataset.telefono || '';
                document.getElementById('edit_activo').checked = btn.dataset.activo === '1';
                swOpenModal('editarPersonal');
            }

            function abrirEliminarPersonal(btn) {
                document.getElementById('eliminarPersonalForm').action = btn.dataset.action;
                document.getElementById('eliminarPersonalNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarPersonal');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ old('_modal') === 'editar' ? 'editarPersonal' : 'crearPersonal' }}');
                });
            </script>
        @endpush
    @endif
@endsection
