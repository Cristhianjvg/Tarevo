<?php

namespace App\Console\Commands;

use App\Models\Rutina;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

#[Signature('tarevo:generar-tareas {--fecha= : Día para el que se generan las tareas (AAAA-MM-DD). Por defecto, hoy}')]
#[Description('Crea las tareas del día a partir de las rutinas activas. Se puede correr varias veces sin duplicar tareas')]
class GenerarTareasDeRutinas extends Command
{
    public function handle(): int
    {
        $opcionFecha = $this->option('fecha');

        if ($opcionFecha !== null && Validator::make(['fecha' => $opcionFecha], ['fecha' => 'date_format:Y-m-d'])->fails()) {
            $this->error('La fecha debe ser válida y tener el formato AAAA-MM-DD.');

            return self::FAILURE;
        }

        $fecha = $opcionFecha !== null ? Carbon::createFromFormat('!Y-m-d', $opcionFecha) : today();
        $creadas = 0;

        Rutina::with('creador')->where('activa', true)->each(function (Rutina $rutina) use ($fecha, &$creadas): void {
            if ($rutina->generarTareaPara($fecha)) {
                $creadas++;
            }
        });

        $this->info("Se crearon {$creadas} tareas para el {$fecha->format('d/m/Y')}.");

        return self::SUCCESS;
    }
}
