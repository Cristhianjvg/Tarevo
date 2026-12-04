@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Usuarios</h1>
            <p class="sw-page-subtitle">Cuentas para entrar al sistema. Cada usuario pertenece a una persona del personal.</p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="swOpenModal('crearUsuario')">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                <span>Agregar usuario</span>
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
                <span class="sw-list-count">{{ $usuarios->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Roles</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>
                                <div class="sw-text-stack">
                                    <span class="sw-table-title">{{ $usuario->nombre }}</span>
                                    <span class="sw-table-subtitle">{{ $usuario->username }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="sw-text-ellipsis" title="{{ $usuario->email }}">{{ $usuario->email }}</span>
                            </td>
                            <td>
                                @foreach ($usuario->roles as $rol)
                                    <span class="sw-badge sw-badge-info">{{ $rol->nombre }}</span>
                                @endforeach
                            </td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    <button type="button" class="sw-bico sw-bico-edit" title="Editar" aria-label="Editar"
                                            data-action="{{ route('usuarios.update', $usuario) }}"
                                            data-id="{{ $usuario->id }}"
                                            data-nombre="{{ $usuario->nombre }}"
                                            data-username="{{ $usuario->username }}"
                                            data-email="{{ $usuario->email }}"
                                            data-roles="{{ $usuario->roles->pluck('id')->toJson() }}"
                                            onclick="abrirEditarUsuario(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    @if ($usuario->id !== auth()->id())
                                        <button type="button" class="sw-bico sw-bico-delete" title="Eliminar" aria-label="Eliminar"
                                                data-action="{{ route('usuarios.destroy', $usuario) }}"
                                                data-nombre="{{ $usuario->nombre }}"
                                                onclick="abrirEliminarUsuario(this)">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-user-lock" aria-hidden="true"></i>
                                    No hay usuarios registrados.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $usuarios->links() }}
        </div>
    </section>

    @include('usuarios.partials.crear-modal')
    @include('usuarios.partials.editar-modal')
    @include('usuarios.partials.eliminar-modal')

    @push('scripts')
        <script>
            function abrirEditarUsuario(btn) {
                var roles = JSON.parse(btn.dataset.roles || '[]');
                document.getElementById('editarUsuarioForm').action = btn.dataset.action;
                document.getElementById('edit_usuario_id').value = btn.dataset.id;
                document.getElementById('edit_usuario_nombre').value = btn.dataset.nombre;
                document.getElementById('edit_usuario_persona').textContent = btn.dataset.nombre;
                document.getElementById('edit_username').value = btn.dataset.username;
                document.getElementById('edit_email').value = btn.dataset.email;
                document.querySelectorAll('#editarUsuarioForm input[name="roles[]"]').forEach(function (casilla) {
                    casilla.checked = roles.indexOf(parseInt(casilla.value, 10)) !== -1;
                });
                document.getElementById('edit_password').value = '';
                document.getElementById('edit_password_confirmation').value = '';
                swOpenModal('editarUsuario');
            }

            function abrirEliminarUsuario(btn) {
                document.getElementById('eliminarUsuarioForm').action = btn.dataset.action;
                document.getElementById('eliminarUsuarioNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarUsuario');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ old('_modal') === 'editar' ? 'editarUsuario' : 'crearUsuario' }}');
                });
            </script>
        @endpush
    @endif
@endsection
