@extends('layouts.app')

@section('title', 'Rutinas')

@section('content')
    @php
        $coloresPrioridad = [
            'alta' => 'sw-badge-error',
            'media' => 'sw-badge-warning',
            'baja' => 'sw-badge-secondary',
        ];
    @endphp

    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Rutinas</h1>
            <p class="sw-page-subtitle">
                Actividades que se repiten. Cada día el sistema crea, a partir de las rutinas activas, las tareas que tocan ese día.
            </p>
        </div>

        <div class="sw-crud-actions">
            <button type="button" class="sw-btn sw-btn-primary" onclick="swOpenModal('crearRutina')">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Agregar rutina</span>
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="sw-alert sw-alert-success">{{ session('success') }}</div>
    @endif

    <section class="sw-card sw-list-card">
        <div class="sw-list-toolbar">
            <div class="sw-list-meta">
                <span class="sw-list-count">{{ $rutinas->total() }} registros</span>
            </div>
        </div>

        <div class="sw-table-wrap sw-list-table-wrap">
            <table class="sw-table">
                <thead>
                    <tr>
                        <th>Rutina</th>
                        <th>Responsable</th>
                        <th>Cuándo</th>
                        <th class="sw-text-center">Estado</th>
                        <th class="sw-text-center sw-table-sticky-col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rutinas as $rutina)
                        <tr>
                            <td>
                                <div class="sw-text-stack">
                                    <span class="sw-table-title">{{ $rutina->nombre }}</span>
                                    <span class="sw-table-subtitle">
                                        <span class="sw-badge {{ $coloresPrioridad[$rutina->prioridad] ?? 'sw-badge-secondary' }}">{{ \App\Modules\Operaciones\Models\Tarea::PRIORIDADES[$rutina->prioridad] ?? $rutina->prioridad }}</span>
                                        {{ $rutina->instalacion->nombre }} · {{ $rutina->tipoTarea->nombre }}
                                    </span>
                                </div>
                            </td>
                            <td>{{ $rutina->responsable?->nombre ?? 'Sin asignar' }}</td>
                            <td>
                                <div class="sw-text-stack">
                                    <span>{{ $rutina->resumenDeFrecuencia() }}</span>
                                    @if ($rutina->duracion_minutos)
                                        <span class="sw-table-subtitle">{{ $rutina->duracion_minutos }} min</span>
                                    @endif
                                </div>
                            </td>
                            <td class="sw-text-center">
                                <span class="sw-badge {{ $rutina->activa ? 'sw-badge-success' : 'sw-badge-secondary' }}">
                                    {{ $rutina->activa ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td class="sw-text-center sw-table-sticky-col">
                                <div class="sw-table-actions">
                                    <button type="button" class="sw-bico sw-bico-info" title="Crear tarea" aria-label="Crear tarea"
                                            data-action="{{ route('rutinas.tareas.store', $rutina) }}"
                                            data-nombre="{{ $rutina->nombre }}"
                                            data-hora="{{ $rutina->hora_programada ? substr($rutina->hora_programada, 0, 5) : '' }}"
                                            onclick="abrirCrearTareaDeRutina(this)">
                                        <i class="fa-solid fa-calendar-plus"></i>
                                    </button>
                                    <button type="button" class="sw-bico sw-bico-edit" title="Editar" aria-label="Editar"
                                            data-action="{{ route('rutinas.update', $rutina) }}"
                                            data-id="{{ $rutina->id }}"
                                            data-rutina="{{ json_encode([
                                                'nombre' => $rutina->nombre,
                                                'descripcion' => $rutina->descripcion,
                                                'instalacion_id' => $rutina->instalacion_id,
                                                'tipo_tarea_id' => $rutina->tipo_tarea_id,
                                                'asignada_a_personal_id' => $rutina->asignada_a_personal_id,
                                                'prioridad' => $rutina->prioridad,
                                                'duracion_minutos' => $rutina->duracion_minutos,
                                                'frecuencia' => $rutina->frecuencia,
                                                'intervalo' => $rutina->intervalo,
                                                'dias_semana' => $rutina->dias_semana ?? [],
                                                'dia_mes' => $rutina->dia_mes,
                                                'mes' => $rutina->mes,
                                                'hora_programada' => $rutina->hora_programada ? substr($rutina->hora_programada, 0, 5) : null,
                                                'fecha_inicio' => $rutina->fecha_inicio->format('Y-m-d'),
                                                'fecha_fin' => $rutina->fecha_fin?->format('Y-m-d'),
                                                'activa' => $rutina->activa,
                                            ]) }}"
                                            onclick="abrirEditarRutina(this)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="sw-bico sw-bico-delete" title="Eliminar" aria-label="Eliminar"
                                            data-action="{{ route('rutinas.destroy', $rutina) }}"
                                            data-nombre="{{ $rutina->nombre }}"
                                            onclick="abrirEliminarRutina(this)">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <span class="sw-empty-state">
                                    <i class="fa-solid fa-repeat" aria-hidden="true"></i>
                                    No hay rutinas registradas.
                                </span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sw-list-pagination">
            {{ $rutinas->links() }}
        </div>
    </section>

    @include('rutinas.partials.crear-modal')
    @include('rutinas.partials.editar-modal')
    @include('rutinas.partials.eliminar-modal')
    @include('rutinas.partials.tarea-modal')

    @push('scripts')
        <script>
            var unidadesDeIntervalo = {
                diaria: ['día', 'días'],
                semanal: ['semana', 'semanas'],
                mensual: ['mes', 'meses'],
                anual: ['año', 'años'],
            };

            /**
             * Muestra solo los campos que usa la frecuencia elegida (días, día del mes, mes)
             * y la unidad de «Repetir cada» (por ejemplo, «semana» o «semanas»).
             */
            function actualizarCamposDeFrecuencia(formulario) {
                var frecuencia = formulario.querySelector('[name="frecuencia"]').value;
                formulario.querySelectorAll('[data-frecuencias]').forEach(function (campo) {
                    campo.style.display = campo.dataset.frecuencias.split(' ').indexOf(frecuencia) === -1 ? 'none' : '';
                });

                var unidad = unidadesDeIntervalo[frecuencia] || ['', ''];
                var intervalo = parseInt(formulario.querySelector('[name="intervalo"]').value, 10);
                formulario.querySelector('[data-unidad-intervalo]').textContent = intervalo > 1 ? unidad[1] : unidad[0];
            }

            document.querySelectorAll('.rutina-form').forEach(function (formulario) {
                formulario.querySelector('[name="frecuencia"]').addEventListener('change', function () {
                    actualizarCamposDeFrecuencia(formulario);
                });
                formulario.querySelector('[name="intervalo"]').addEventListener('input', function () {
                    actualizarCamposDeFrecuencia(formulario);
                });
                actualizarCamposDeFrecuencia(formulario);
            });

            function abrirEditarRutina(btn) {
                var rutina = JSON.parse(btn.dataset.rutina);
                var formulario = document.getElementById('editarRutinaForm');
                formulario.action = btn.dataset.action;
                document.getElementById('edit_rutina_id').value = btn.dataset.id;

                ['nombre', 'descripcion', 'instalacion_id', 'tipo_tarea_id', 'asignada_a_personal_id', 'prioridad',
                    'duracion_minutos', 'frecuencia', 'intervalo', 'dia_mes', 'mes', 'hora_programada', 'fecha_inicio', 'fecha_fin'
                ].forEach(function (campo) {
                    formulario.querySelector('[name="' + campo + '"]').value = rutina[campo] === null ? '' : rutina[campo];
                });

                formulario.querySelectorAll('input[name="dias_semana[]"]').forEach(function (casilla) {
                    casilla.checked = rutina.dias_semana.indexOf(parseInt(casilla.value, 10)) !== -1;
                });
                formulario.querySelector('[name="activa"]').checked = rutina.activa;

                actualizarCamposDeFrecuencia(formulario);
                swOpenModal('editarRutina');
            }

            function abrirCrearTareaDeRutina(btn) {
                var formulario = document.getElementById('tareaDeRutinaForm');
                formulario.action = btn.dataset.action;
                document.getElementById('tarea_rutina_action').value = btn.dataset.action;
                document.getElementById('tarea_rutina_nombre').value = btn.dataset.nombre;
                document.getElementById('tareaDeRutinaNombre').textContent = btn.dataset.nombre;
                document.getElementById('tarea_rutina_fecha').value = formulario.dataset.fechaHoy;
                document.getElementById('tarea_rutina_hora').value = btn.dataset.hora;
                formulario.querySelectorAll('.sw-hint-error').forEach(function (mensaje) { mensaje.remove(); });
                formulario.querySelectorAll('.sw-error').forEach(function (campo) { campo.classList.remove('sw-error'); });
                swOpenModal('tareaDeRutina');
            }

            function abrirEliminarRutina(btn) {
                document.getElementById('eliminarRutinaForm').action = btn.dataset.action;
                document.getElementById('eliminarRutinaNombre').textContent = btn.dataset.nombre;
                swOpenModal('eliminarRutina');
            }
        </script>
    @endpush

    @if ($errors->any())
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    swOpenModal('{{ ['editar' => 'editarRutina', 'tarea' => 'tareaDeRutina'][old('_modal')] ?? 'crearRutina' }}');
                });
            </script>
        @endpush
    @endif
@endsection
