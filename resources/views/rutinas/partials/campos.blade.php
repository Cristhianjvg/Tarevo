{{--
    Campos del formulario de rutinas, compartidos por los modales de crear y editar.
    Recibe $p (prefijo de los id) y $reabrir (si el modal vuelve con errores y debe mostrar lo enviado).
--}}
@php
    $valor = fn (string $campo, mixed $defecto = null): mixed => $reabrir ? old($campo, $defecto) : $defecto;
    $diasElegidos = array_map('intval', $valor('dias_semana', []) ?? []);
@endphp

<div class="sw-field">
    <label class="sw-label" for="{{ $p }}nombre">Nombre</label>
    <input class="sw-input @if ($reabrir) @error('nombre') sw-error @enderror @endif" id="{{ $p }}nombre" name="nombre" maxlength="255" value="{{ $valor('nombre') }}" required>
    @if ($reabrir) @error('nombre')
        <span class="sw-hint-error">{{ $message }}</span>
    @enderror @endif
</div>

<div class="sw-field">
    <label class="sw-label" for="{{ $p }}descripcion">Descripción y protocolo</label>
    <textarea class="sw-input @if ($reabrir) @error('descripcion') sw-error @enderror @endif" id="{{ $p }}descripcion" name="descripcion" rows="4">{{ $valor('descripcion') }}</textarea>
    @if ($reabrir) @error('descripcion')
        <span class="sw-hint-error">{{ $message }}</span>
    @enderror @endif
</div>

<div class="sw-row">
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}instalacion_id">Instalación</label>
            <select class="sw-select @if ($reabrir) @error('instalacion_id') sw-error @enderror @endif" id="{{ $p }}instalacion_id" name="instalacion_id" required>
                <option value="">Selecciona una instalación</option>
                @foreach ($instalaciones as $instalacion)
                    <option value="{{ $instalacion->id }}" @selected($valor('instalacion_id') == $instalacion->id)>{{ $instalacion->nombre }}</option>
                @endforeach
            </select>
            @if ($reabrir) @error('instalacion_id')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}tipo_tarea_id">Tipo de tarea</label>
            <select class="sw-select @if ($reabrir) @error('tipo_tarea_id') sw-error @enderror @endif" id="{{ $p }}tipo_tarea_id" name="tipo_tarea_id" required>
                <option value="">Selecciona un tipo</option>
                @foreach ($tiposTarea as $tipo)
                    <option value="{{ $tipo->id }}" @selected($valor('tipo_tarea_id') == $tipo->id)>{{ $tipo->nombre }}</option>
                @endforeach
            </select>
            @if ($reabrir) @error('tipo_tarea_id')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}asignada_a_personal_id">Responsable</label>
            <select class="sw-select @if ($reabrir) @error('asignada_a_personal_id') sw-error @enderror @endif" id="{{ $p }}asignada_a_personal_id" name="asignada_a_personal_id" required>
                <option value="">Selecciona un responsable</option>
                @foreach ($responsables as $responsable)
                    <option value="{{ $responsable->id }}" @selected($valor('asignada_a_personal_id') == $responsable->id)>{{ $responsable->nombre }}</option>
                @endforeach
            </select>
            @if ($reabrir) @error('asignada_a_personal_id')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-3">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}prioridad">Prioridad</label>
            <select class="sw-select @if ($reabrir) @error('prioridad') sw-error @enderror @endif" id="{{ $p }}prioridad" name="prioridad" required>
                @foreach (\App\Modules\Operaciones\Models\Tarea::PRIORIDADES as $clave => $etiqueta)
                    <option value="{{ $clave }}" @selected($valor('prioridad', 'media') === $clave)>{{ $etiqueta }}</option>
                @endforeach
            </select>
            @if ($reabrir) @error('prioridad')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-3">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}duracion_minutos">Duración (min)</label>
            <input class="sw-input @if ($reabrir) @error('duracion_minutos') sw-error @enderror @endif" id="{{ $p }}duracion_minutos" name="duracion_minutos" type="number" min="1" max="1440" inputmode="numeric" value="{{ $valor('duracion_minutos') }}">
            @if ($reabrir) @error('duracion_minutos')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}frecuencia">Frecuencia</label>
            <select class="sw-select @if ($reabrir) @error('frecuencia') sw-error @enderror @endif" id="{{ $p }}frecuencia" name="frecuencia" required>
                @foreach (\App\Modules\Operaciones\Models\Rutina::FRECUENCIAS as $clave => $etiqueta)
                    <option value="{{ $clave }}" @selected($valor('frecuencia', 'diaria') === $clave)>{{ $etiqueta }}</option>
                @endforeach
            </select>
            @if ($reabrir) @error('frecuencia')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-3">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}intervalo">Repetir cada</label>
            <input class="sw-input @if ($reabrir) @error('intervalo') sw-error @enderror @endif" id="{{ $p }}intervalo" name="intervalo" type="number" min="1" max="365" inputmode="numeric" value="{{ $valor('intervalo', 1) }}" required>
            <span class="sw-hint" data-unidad-intervalo></span>
            @if ($reabrir) @error('intervalo')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-3">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}hora_programada">Hora</label>
            <input class="sw-input @if ($reabrir) @error('hora_programada') sw-error @enderror @endif" id="{{ $p }}hora_programada" name="hora_programada" type="time" value="{{ $valor('hora_programada') }}">
            @if ($reabrir) @error('hora_programada')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
</div>

<div class="sw-field" data-frecuencias="diaria semanal">
    <span class="sw-label">Días de la semana</span>
    <div class="sw-d-flex sw-flex-wrap sw-gap-3">
        @foreach (\App\Modules\Operaciones\Models\Rutina::DIAS_SEMANA as $numero => $dia)
            <label>
                <input type="checkbox" class="sw-checkbox-input" name="dias_semana[]" value="{{ $numero }}" @checked(in_array($numero, $diasElegidos, true))>
                {{ $dia }}
            </label>
        @endforeach
    </div>
    <span class="sw-hint" data-frecuencias="diaria">Sin marcar ninguno, se repite todos los días.</span>
    <span class="sw-hint" data-frecuencias="semanal">Marca al menos un día.</span>
    @if ($reabrir) @error('dias_semana')
        <span class="sw-hint-error">{{ $message }}</span>
    @enderror @endif
</div>

<div class="sw-row">
    <div class="sw-col-6" data-frecuencias="mensual anual">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}dia_mes">Día del mes</label>
            <input class="sw-input @if ($reabrir) @error('dia_mes') sw-error @enderror @endif" id="{{ $p }}dia_mes" name="dia_mes" type="number" min="1" max="31" inputmode="numeric" value="{{ $valor('dia_mes') }}">
            @if ($reabrir) @error('dia_mes')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6" data-frecuencias="anual">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}mes">Mes</label>
            <input class="sw-input @if ($reabrir) @error('mes') sw-error @enderror @endif" id="{{ $p }}mes" name="mes" type="number" min="1" max="12" inputmode="numeric" value="{{ $valor('mes') }}">
            @if ($reabrir) @error('mes')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}fecha_inicio">Desde</label>
            <input class="sw-input @if ($reabrir) @error('fecha_inicio') sw-error @enderror @endif" id="{{ $p }}fecha_inicio" name="fecha_inicio" type="date" value="{{ $valor('fecha_inicio', $p === 'crear_rutina_' ? today()->format('Y-m-d') : null) }}" required>
            @if ($reabrir) @error('fecha_inicio')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
    <div class="sw-col-6">
        <div class="sw-field">
            <label class="sw-label" for="{{ $p }}fecha_fin">Hasta (opcional)</label>
            <input class="sw-input @if ($reabrir) @error('fecha_fin') sw-error @enderror @endif" id="{{ $p }}fecha_fin" name="fecha_fin" type="date" value="{{ $valor('fecha_fin') }}">
            @if ($reabrir) @error('fecha_fin')
                <span class="sw-hint-error">{{ $message }}</span>
            @enderror @endif
        </div>
    </div>
</div>

<div class="sw-field">
    <label class="sw-switch">
        <input type="checkbox" class="sw-switch-input" name="activa" value="1" @checked($reabrir && old('_token') !== null ? old('activa') : $p === 'crear_rutina_')>
        <span class="sw-switch-track" aria-hidden="true"><span class="sw-switch-thumb"></span></span>
        <span class="sw-switch-label">Activa (genera tareas)</span>
    </label>
</div>
