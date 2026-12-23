@extends('layouts.app')

@section('title', 'Bitácora')

@section('content')
    @php
        $estados = \App\Modules\Operaciones\Models\Tarea::ESTADOS;
    @endphp

    <div class="sw-page-header sw-crud-head">
        <div class="sw-crud-title">
            <h1 class="sw-page-title">Bitácora</h1>
            <p class="sw-page-subtitle">
                {{ $tarea->titulo }} · {{ $tarea->instalacion->nombre }}
            </p>
        </div>

        <div class="sw-crud-actions">
            <a href="{{ route('tareas.index') }}" class="sw-btn sw-btn-ghost">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Volver a tareas</span>
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="sw-alert sw-alert-success">{{ session('success') }}</div>
    @endif

    <section class="sw-card sw-mb-4">
        <form action="{{ route('tareas.bitacora.store', $tarea) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="sw-field">
                <label class="sw-label" for="bitacora_nota">Nota</label>
                <textarea class="sw-textarea @error('nota') sw-error @enderror" id="bitacora_nota" name="nota"
                          rows="3" maxlength="2000"
                          placeholder="Qué se hizo, qué se encontró o qué falta">{{ old('nota') }}</textarea>
                @error('nota')
                    <span class="sw-hint-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="sw-field">
                <label class="sw-label" for="bitacora_foto">Foto de evidencia</label>
                <input class="sw-input @error('foto') sw-error @enderror" id="bitacora_foto" name="foto"
                       type="file" accept="image/jpeg,image/png,image/webp"
                       aria-describedby="bitacora_foto_ayuda @error('foto') bitacora_foto_error @enderror"
                       @error('foto') aria-invalid="true" @enderror>
                <span class="sw-hint" id="bitacora_foto_ayuda">Puedes agregar una nota, una foto o ambas. JPG, PNG o WebP, hasta 5 MB.</span>
                @error('foto')
                    <span class="sw-hint-error" id="bitacora_foto_error">{{ $message }}</span>
                @enderror
            </div>

            <div class="sw-form-actions">
                <button type="submit" class="sw-btn sw-btn-primary">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Agregar a la bitácora</span>
                </button>
            </div>
        </form>
    </section>

    <section class="sw-card">
        <h2 class="sw-card-title">Historial</h2>

        @if ($bitacoras->isEmpty())
            <span class="sw-empty-state">
                <i class="fa-solid fa-book" aria-hidden="true"></i>
                Esta tarea todavía no tiene movimientos.
            </span>
        @else
            <div class="sw-activity-list">
                @foreach ($bitacoras as $bitacora)
                    <div class="sw-activity-item">
                        @if ($bitacora->esCambioDeEstado())
                            <span class="sw-activity-icon sw-activity-icon-venta" aria-hidden="true">
                                <i class="fa-solid fa-arrow-right-arrow-left"></i>
                            </span>
                        @else
                            <span class="sw-activity-icon sw-activity-icon-compra" aria-hidden="true">
                                <i class="fa-solid fa-note-sticky"></i>
                            </span>
                        @endif

                        <div class="sw-activity-body">
                            <span class="sw-activity-title">
                                @if ($bitacora->foto_evidencia)
                                    Evidencia fotográfica
                                @elseif (! $bitacora->esCambioDeEstado())
                                    Nota
                                @elseif ($bitacora->estado_anterior === null)
                                    Tarea creada
                                @else
                                    {{ $estados[$bitacora->estado_anterior] ?? $bitacora->estado_anterior }}
                                    → {{ $estados[$bitacora->estado_nuevo] ?? $bitacora->estado_nuevo }}
                                @endif
                            </span>
                            <span class="sw-activity-subtitle">
                                {{ $bitacora->usuario?->nombre ?? 'Usuario eliminado' }}
                                · {{ $bitacora->created_at->format('d/m/Y H:i') }}
                            </span>
                            @if ($bitacora->nota)
                                <p class="sw-card-body sw-mt-1 sw-mb-0">{!! nl2br(e($bitacora->nota)) !!}</p>
                            @endif
                            @if ($bitacora->foto_evidencia)
                                <a class="sw-btn sw-btn-ghost sw-btn-sm sw-mt-1"
                                   href="{{ route('tareas.bitacora.foto', [$tarea, $bitacora]) }}">
                                    <i class="fa-solid fa-image" aria-hidden="true"></i>
                                    <span>Ver foto</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
