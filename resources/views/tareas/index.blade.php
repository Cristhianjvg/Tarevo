@extends('layouts.app')

@section('title', 'Tareas')

@section('content')
    @php
        $estados = \App\Modules\Operaciones\Models\Tarea::ESTADOS;

        $coloresEstado = [
            'pendiente' => 'sw-badge-warning',
            'en_progreso' => 'sw-badge-info',
            'completada' => 'sw-badge-success',
            'cancelada' => 'sw-badge-secondary',
        ];

        $coloresPrioridad = [
            'alta' => 'sw-badge-error',
            'media' => 'sw-badge-warning',
            'baja' => 'sw-badge-secondary',
        ];

        $siguienteEstado = [
            'pendiente' => ['estado' => 'en_progreso', 'etiqueta' => 'Iniciar', 'icono' => 'fa-play'],
            'en_progreso' => ['estado' => 'completada', 'etiqueta' => 'Completar', 'icono' => 'fa-check'],
            'completada' => ['estado' => 'pendiente', 'etiqueta' => 'Reabrir', 'icono' => 'fa-rotate-left'],
            'cancelada' => ['estado' => 'pendiente', 'etiqueta' => 'Reabrir', 'icono' => 'fa-rotate-left'],
        ];
    @endphp

    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Gestión de tareas</h1>
            <p class="sw-page-subtitle">
                Tareas registradas, con su instalación y responsable.
            </p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="abrirCrearTarea()">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Agregar tarea</span>
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="sw-alert sw-alert-success">{{ session('success') }}</div>
    @endif

    <section class="sw-card sw-list-card">
        <div class="sw-list-toolbar">
            <form action="{{ route('tareas.index') }}" method="GET" class="sw-list-search" aria-label="Filtrar tareas">
                <div class="sw-list-filter-row">
                    <div class="sw-list-filter-control">
                        <label class="sw-list-search-label" for="tareas_fecha">Fecha programada</label>
                        <input class="sw-input" id="tareas_fecha" name="fecha" type="date" value="{{ $fecha }}" required>
                    </div>
                    <div class="sw-list-filter-actions">
                        <button type="submit" class="sw-btn sw-btn-primary sw-btn-sm">Filtrar</button>
                        <a href="{{ route('tareas.index') }}" class="sw-btn sw-btn-ghost sw-btn-sm">Hoy</a>
                        <a href="{{ route('tareas.index', ['sin_fecha' => 1]) }}" class="sw-btn sw-btn-ghost sw-btn-sm"
                           @if ($fecha === null) aria-current="page" @endif>Sin fecha</a>
                    </div>
                </div>
                @error('fecha')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
                @error('sin_fecha')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
            </form>
            <div class="sw-list-meta">
                <span class="sw-list-count">{{ $tareas->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Tarea</th>
                        <th>Tipo</th>
                        <th>Responsable</th>
                        <th>Programada para</th>
                        <th class="sw-text-center">Estado</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tareas as $tarea)
                        @php
                            $etiquetaEstado = $estados[$tarea->estado] ?? $tarea->estado;

                            $datosEditar = new \Illuminate\View\ComponentAttributeBag([
                                'data-action' => route('tareas.update', $tarea),
                                'data-id' => $tarea->id,
                                'data-titulo' => e($tarea->titulo),
                                'data-descripcion' => e($tarea->descripcion),
                                'data-instalacion-id' => $tarea->instalacion_id,
                                'data-tipo-tarea-id' => $tarea->tipo_tarea_id,
                                'data-asignada-a' => $tarea->asignada_a_personal_id,
                                'data-programada-para' => $tarea->programada_para?->format('Y-m-d\TH:i'),
                                'data-estado' => $tarea->estado,
                                'data-prioridad' => $tarea->prioridad,
                                'data-duracion-minutos' => $tarea->duracion_minutos,
                            ]);

                            $datosEliminar = new \Illuminate\View\ComponentAttributeBag([
                                'data-action' => route('tareas.destroy', $tarea),
                                'data-nombre' => e($tarea->titulo),
                            ]);
                        @endphp
                        <tr>
                            <td>
                                <div class="sw-text-stack">
                                    <a href="{{ route('tareas.bitacora.index', $tarea) }}" class="sw-table-title"
                                       title="Ver bitácora">{{ $tarea->titulo }}</a>
                                    <span class="sw-table-subtitle">
                                        <span class="sw-badge {{ $coloresPrioridad[$tarea->prioridad] ?? 'sw-badge-secondary' }}">{{ \App\Modules\Operaciones\Models\Tarea::PRIORIDADES[$tarea->prioridad] ?? $tarea->prioridad }}</span>
                                        {{ $tarea->instalacion->nombre }}
                                    </span>
                                </div>
                            </td>
                            <td>{{ $tarea->tipoTarea->nombre }}</td>
                            <td>{{ $tarea->responsable?->nombre ?? 'Sin asignar' }}</td>
                            <td>
                                <div class="sw-text-stack">
                                    {{-- Las tareas sin hora (de rutinas «durante la jornada») se guardan a las 00:00 --}}
                                    <span>{{ $tarea->programada_para?->format($tarea->programada_para->format('H:i') === '00:00' ? 'd/m/Y' : 'd/m/Y H:i') ?? '—' }}</span>
                                    @if ($tarea->duracion_minutos)
                                        <span class="sw-table-subtitle">{{ $tarea->duracion_minutos }} min</span>
                                    @endif
                                    @if ($tarea->realizada_en)
                                        <span class="sw-table-subtitle">Realizada {{ $tarea->realizada_en->format('d/m/Y H:i') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="sw-text-center">
                                <span class="sw-badge sw-badge-collapsible {{ $coloresEstado[$tarea->estado] ?? 'sw-badge-info' }}"
                                      title="{{ $etiquetaEstado }}">
                                    <i class="fa-solid fa-circle" aria-hidden="true"></i>
                                    <span class="sw-badge-label">{{ $etiquetaEstado }}</span>
                                </span>
                            </td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    @isset($siguienteEstado[$tarea->estado])
                                        @php($accion = $siguienteEstado[$tarea->estado])
                                        <form method="POST" action="{{ route('tareas.estado', $tarea) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="estado" value="{{ $accion['estado'] }}">
                                            <button type="submit" class="sw-bico sw-bico-info"
                                                    title="{{ $accion['etiqueta'] }}" aria-label="{{ $accion['etiqueta'] }}">
                                                <i class="fa-solid {{ $accion['icono'] }}"></i>
                                            </button>
                                        </form>
                                    @endisset
                                    <button type="button" class="sw-bico sw-bico-edit sw-bico-hide-compact"
                                            title="Editar" aria-label="Editar"
                                            {{ $datosEditar }}
                                            onclick="abrirEditarTarea(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="sw-bico sw-bico-delete sw-bico-hide-compact"
                                            title="Eliminar" aria-label="Eliminar"
                                            {{ $datosEliminar }}
                                            onclick="abrirEliminarTarea(this)">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>

                                    {{-- Por debajo de 1200px, Editar y Eliminar también pasan a este menú --}}
                                    <div class="sw-row-menu">
                                        <button type="button" class="sw-bico sw-row-menu-trigger"
                                                title="Más acciones" aria-label="Más acciones"
                                                aria-haspopup="true" aria-expanded="false"
                                                onclick="swToggleRowMenu(this)">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="sw-row-menu-dropdown">
                                            <a href="{{ route('tareas.bitacora.index', $tarea) }}"
                                               class="sw-row-menu-item">
                                                <i class="fa-solid fa-book"></i>
                                                <span>Bitácora</span>
                                            </a>
                                            <button type="button" class="sw-row-menu-item"
                                                    {{ $datosEditar }}
                                                    onclick="abrirDuplicarTarea(this)">
                                                <i class="fa-solid fa-copy"></i>
                                                <span>Duplicar</span>
                                            </button>
                                            <button type="button" class="sw-row-menu-item sw-row-menu-compact-only"
                                                    {{ $datosEditar }}
                                                    onclick="abrirEditarTarea(this)">
                                                <i class="fa-solid fa-pen"></i>
                                                <span>Editar</span>
                                            </button>
                                            <button type="button" class="sw-row-menu-item sw-row-menu-compact-only"
                                                    {{ $datosEliminar }}
                                                    onclick="abrirEliminarTarea(this)">
                                                <i class="fa-solid fa-trash"></i>
                                                <span>Eliminar</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                    {{ $fecha === null ? 'No hay tareas sin fecha.' : 'No hay tareas programadas para esta fecha.' }}
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $tareas->links() }}
        </div>
    </section>

    @include('tareas.partials.crear-modal')
    @include('tareas.partials.editar-modal')
    @include('tareas.partials.eliminar-modal')

    @push('scripts')
        <script>
            function prepararCrearTarea(titulo, duplicando) {
                const form = document.getElementById('crearTareaForm');
                form.reset();
                form.dataset.duplicando = duplicando ? '1' : '';
                document.getElementById('crearTareaTitle').textContent = titulo;
            }

            function abrirCrearTarea() {
                // Solo se limpia si el formulario quedó con los datos de una tarea duplicada.
                if (document.getElementById('crearTareaForm').dataset.duplicando) {
                    prepararCrearTarea('Agregar tarea', false);
                }
                swOpenModal('crearTarea');
            }

            function abrirDuplicarTarea(btn) {
                swCloseAllRowMenus();
                prepararCrearTarea('Duplicar tarea', true);
                document.getElementById('tarea_titulo').value = btn.dataset.titulo || '';
                document.getElementById('tarea_descripcion').value = btn.dataset.descripcion || '';
                document.getElementById('tarea_instalacion_id').value = btn.dataset.instalacionId;
                document.getElementById('tarea_tipo_tarea_id').value = btn.dataset.tipoTareaId;
                document.getElementById('tarea_asignada_a').value = btn.dataset.asignadaA || '';
                document.getElementById('tarea_programada_para').value = btn.dataset.programadaPara || '';
                document.getElementById('tarea_prioridad').value = btn.dataset.prioridad;
                document.getElementById('tarea_duracion_minutos').value = btn.dataset.duracionMinutos || '';
                swOpenModal('crearTarea');
            }

            function abrirEditarTarea(btn) {
                swCloseAllRowMenus();
                document.getElementById('editarTareaForm').action = btn.dataset.action;
                document.getElementById('edit_tarea_id').value = btn.dataset.id;
                document.getElementById('edit_tarea_titulo').value = btn.dataset.titulo || '';
                document.getElementById('edit_tarea_descripcion').value = btn.dataset.descripcion || '';
                document.getElementById('edit_tarea_instalacion_id').value = btn.dataset.instalacionId;
                document.getElementById('edit_tarea_tipo_tarea_id').value = btn.dataset.tipoTareaId;
                document.getElementById('edit_tarea_asignada_a').value = btn.dataset.asignadaA || '';
                document.getElementById('edit_tarea_programada_para').value = btn.dataset.programadaPara || '';
                document.getElementById('edit_tarea_estado').value = btn.dataset.estado;
                document.getElementById('edit_tarea_prioridad').value = btn.dataset.prioridad;
                document.getElementById('edit_tarea_duracion_minutos').value = btn.dataset.duracionMinutos || '';
                swOpenModal('editarTarea');
            }

            function abrirEliminarTarea(btn) {
                swCloseAllRowMenus();
                document.getElementById('eliminarTareaForm').action = btn.dataset.action;
                document.getElementById('eliminarTareaNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarTarea');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ old('_modal') === 'editar' ? 'editarTarea' : 'crearTarea' }}');
                });
            </script>
        @endpush
    @endif
@endsection
