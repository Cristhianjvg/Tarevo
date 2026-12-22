<?php

namespace Database\Seeders;

use App\Modules\Configuracion\Models\Rol;
use App\Modules\Configuracion\Models\User;
use App\Modules\Operaciones\Models\Instalacion;
use App\Modules\Operaciones\Models\Rutina;
use App\Modules\Operaciones\Models\TipoTarea;
use App\Modules\Personal\Models\Personal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carga el cronograma de actividades de la Jefatura de Escenarios Deportivos
 * (hoja «Cronograma_Prototipo_2026-12-01»): el personal, el usuario de Fabian,
 * las instalaciones y las 28 rutinas.
 *
 * Solo crea lo que falta, así que se puede correr varias veces sin duplicar
 * nada ni pisar lo que el supervisor haya cambiado después desde la aplicación.
 */
class CronogramaSeeder extends Seeder
{
    private const LUNES_A_VIERNES = [0, 1, 2, 3, 4];

    private const MIERCOLES = [2];

    /**
     * @var array<string, string|null>
     */
    private const PERSONAL = [
        'Fabian' => 'Jefe de Escenarios Deportivos',
        'Klever Jiménez' => 'Auxiliar de Mantenimiento',
        'Cesar Espinoza' => 'Auxiliar de Mantenimiento',
        'Carlos Sotomayor' => 'Chofer / Auxiliar de Mantenimiento',
        'Jhovanny Alverca' => 'Encargado de Obras, Mantenimiento e Infraestructura',
    ];

    public function run(): void
    {
        $this->call([RolesSeeder::class, TiposTareaSeeder::class]);

        DB::transaction(function (): void {
            $personal = collect(self::PERSONAL)->map(
                fn (string $cargo, string $nombre): Personal => Personal::firstOrCreate(['nombre' => $nombre], ['cargo' => $cargo])
            );

            $fabian = $this->usuarioDeFabian($personal['Fabian']);
            $tiposTarea = TipoTarea::pluck('id', 'nombre');

            foreach ($this->actividades() as $actividad) {
                $instalacion = Instalacion::firstOrCreate(
                    ['nombre' => $actividad['instalacion']],
                    ['user_id' => $fabian->id],
                );

                Rutina::firstOrCreate(
                    ['instalacion_id' => $instalacion->id, 'nombre' => $actividad['nombre']],
                    [
                        'tipo_tarea_id' => $tiposTarea[$actividad['tipo']],
                        'creada_por_user_id' => $fabian->id,
                        'asignada_a_personal_id' => $personal[$actividad['responsable']]->id,
                        'descripcion' => $actividad['protocolo']."\n\n".implode("\n", $actividad['detalles']),
                        'frecuencia' => $actividad['frecuencia'],
                        'intervalo' => 1,
                        'dias_semana' => $actividad['dias'],
                        'hora_programada' => $actividad['hora'],
                        'duracion_minutos' => $actividad['duracion'],
                        'prioridad' => $actividad['prioridad'],
                        'fecha_inicio' => today(),
                        'activa' => $actividad['activa'],
                    ],
                );
            }
        });
    }

    private function usuarioDeFabian(Personal $fabian): User
    {
        $usuario = User::firstWhere('personal_id', $fabian->id);

        if (! $usuario) {
            $password = env('SEEDER_PASSWORD');

            if (! is_string($password) || $password === '') {
                throw new RuntimeException(
                    'Define SEEDER_PASSWORD en el entorno: es la contraseña inicial del usuario de Fabian.'
                );
            }

            $usuario = User::create([
                'personal_id' => $fabian->id,
                'username' => 'fabian',
                'email' => 'fabian@tarevo.test',
                'password' => $password,
            ]);
        }

        $usuario->roles()->syncWithoutDetaching(
            Rol::whereIn('slug', ['supervisor', 'encargado_operativo'])->pluck('id')
        );

        return $usuario;
    }

    /**
     * Las 28 actividades de la hoja (filas 2 a 29; las filas 30 a 57 las repiten).
     *
     * @return list<array{responsable: string, instalacion: string, nombre: string, tipo: string, frecuencia: string, dias: list<int>|null, hora: string|null, duracion: int|null, prioridad: string, activa: bool, protocolo: string, detalles: list<string>}>
     */
    private function actividades(): array
    {
        $diaria = fn (array $actividad): array => [
            'frecuencia' => 'diaria',
            'dias' => self::LUNES_A_VIERNES,
            'activa' => true,
            ...$actividad,
        ];

        $miercoles = fn (array $actividad): array => $diaria([
            'frecuencia' => 'semanal',
            'dias' => self::MIERCOLES,
            'hora' => null,
            ...$actividad,
        ]);

        // Dependen de cuándo haya partido: quedan desactivadas hasta definir cómo programarlas.
        $prepartido = fn (array $actividad): array => $diaria([
            'dias' => null,
            'hora' => null,
            'duracion' => null,
            'activa' => false,
            ...$actividad,
        ]);

        return [
            // Klever Jiménez
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Sala de Karate Do',
                'nombre' => 'Limpieza y desinfección de la sala de Karate Do', 'tipo' => 'Limpieza',
                'hora' => '08:00', 'duracion' => 45, 'prioridad' => 'media',
                'protocolo' => 'Limpieza, desinfección integral y acondicionamiento del área de entrenamiento.',
                'detalles' => ['Tramo: Área de entrenamiento'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Sala de Tae Kwon Do',
                'nombre' => 'Aseo del tatami y ventilación de la sala de Tae Kwon Do', 'tipo' => 'Limpieza',
                'hora' => '08:45', 'duracion' => 45, 'prioridad' => 'media',
                'protocolo' => 'Aseo profundo de la superficie de práctica (tatami) y ventilación de la sala.',
                'detalles' => ['Tramo: Tatami y sala'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Salas de Ajedrez 1 y 2',
                'nombre' => 'Mantenimiento y desinfección de las salas de Ajedrez', 'tipo' => 'Limpieza',
                'hora' => '09:30', 'duracion' => 90, 'prioridad' => 'baja',
                'protocolo' => 'Mantenimiento, ordenamiento, barrido y desinfección general de mobiliario.',
                'detalles' => ['Tramo: Salas 1 y 2'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Sala de Boxeo',
                'nombre' => 'Limpieza y desinfección de la sala de Boxeo', 'tipo' => 'Limpieza',
                'hora' => '11:00', 'duracion' => 30, 'prioridad' => 'media',
                'protocolo' => 'Limpieza, desinfección y orden de la zona de sacos y cuadrilátero.',
                'detalles' => ['Tramo: Cuadrilátero y sacos'],
            ]),
            $miercoles([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Coliseos de Gimnasia y Lucha',
                'nombre' => 'Limpieza profunda de coliseos – Klever Jiménez', 'tipo' => 'Limpieza',
                'duracion' => 180, 'prioridad' => 'media',
                'protocolo' => 'Limpieza profunda, barrido y desinfección de coliseos de Gimnasia y Lucha.',
                'detalles' => ['Horario: jornada de los miércoles', 'Tramo: Coliseos especializados'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Pasillos Administrativos',
                'nombre' => 'Barrido de vías internas, accesos y corredores', 'tipo' => 'Limpieza',
                'hora' => null, 'duracion' => null, 'prioridad' => 'alta',
                'protocolo' => 'Barrido general de vías internas, limpieza de accesos y corredores.',
                'detalles' => ['Horario: durante la jornada', 'Tramo: Ingreso Ambulancia hasta Salón de levantamiento de pesas'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Gestión de Residuos',
                'nombre' => 'Recolección y evacuación de basura', 'tipo' => 'Gestión de residuos',
                'hora' => null, 'duracion' => null, 'prioridad' => 'alta',
                'protocolo' => 'Recolección, vaciado y evacuación final de contenedores de basura.',
                'detalles' => ['Horario: continuo durante la jornada', 'Tramo: Tachos del sector asignados'],
            ]),
            $prepartido([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Estadio - Graderío Preferencia',
                'nombre' => 'Limpieza prepartido del Graderío Preferencia', 'tipo' => 'Limpieza',
                'prioridad' => 'alta',
                'protocolo' => 'Aseo profundo, barrido de graderíos, desinfección de baños y gradas de acceso.',
                'detalles' => ['Horario: 24 h antes del evento (plan prepartido)', 'Tramo: Graderío Preferencia'],
            ]),
            $diaria([
                'responsable' => 'Klever Jiménez', 'instalacion' => 'Áreas bajo intervención edilicia',
                'nombre' => 'Apoyo en obras – Klever Jiménez', 'tipo' => 'Obras e infraestructura',
                'hora' => '11:30', 'duracion' => null, 'prioridad' => 'media',
                'protocolo' => 'Asistencia en trabajos de construcción, albañilería y remodelación de instalaciones.',
                'detalles' => ['Horario: 11:30 en adelante (tarde)', 'Tramo: Áreas en obras', 'Coordina: Jhovanny Alverca'],
            ]),

            // Cesar Espinoza
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Baterías Sanitarias de Palco',
                'nombre' => 'Limpieza y abastecimiento de baterías sanitarias', 'tipo' => 'Limpieza',
                'hora' => '08:00', 'duracion' => 60, 'prioridad' => 'alta',
                'protocolo' => 'Limpieza profunda, desinfección y abastecimiento de insumos sanitarios.',
                'detalles' => ['Tramo: Baterías sanitarias'],
            ]),
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Sala de Tae Kwon Do (Selección)',
                'nombre' => 'Aseo de la sala de Tae Kwon Do (Selección)', 'tipo' => 'Limpieza',
                'hora' => '09:00', 'duracion' => 45, 'prioridad' => 'media',
                'protocolo' => 'Aseo, barrido y desinfección de la superficie de entrenamiento.',
                'detalles' => ['Tramo: Sala selección'],
            ]),
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Sala de Tenis de Mesa',
                'nombre' => 'Mantenimiento y orden de la sala de Tenis de Mesa', 'tipo' => 'Limpieza',
                'hora' => '09:45', 'duracion' => 45, 'prioridad' => 'media',
                'protocolo' => 'Mantenimiento, barrido y ordenamiento del área de juego e instalaciones.',
                'detalles' => ['Tramo: Área de juego'],
            ]),
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Sala de Levantamiento de Pesas',
                'nombre' => 'Limpieza de plataformas y discos', 'tipo' => 'Limpieza',
                'hora' => '10:30', 'duracion' => 30, 'prioridad' => 'media',
                'protocolo' => 'Limpieza, desinfección de plataformas, discos y zona de entrenamiento.',
                'detalles' => ['Tramo: Plataformas y discos'],
            ]),
            $miercoles([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Coliseos de Gimnasia y Lucha',
                'nombre' => 'Mantenimiento integral de coliseos – Cesar Espinoza', 'tipo' => 'Limpieza',
                'duracion' => 180, 'prioridad' => 'media',
                'protocolo' => 'Mantenimiento integral, barrido y desinfección de coliseos especializados (Gimnasia Artística/Rítmica y Lucha).',
                'detalles' => ['Horario: jornada de los miércoles', 'Tramo: Coliseos especializados'],
            ]),
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Pasillos Exteriores y Accesos',
                'nombre' => 'Barrido de pasillos y accesos – Cesar Espinoza', 'tipo' => 'Limpieza',
                'hora' => null, 'duracion' => null, 'prioridad' => 'alta',
                'protocolo' => 'Barrido integral de pasillos, accesos de público y corredores hasta la sala de prensa.',
                'detalles' => ['Horario: durante la jornada', 'Tramo: General Sur (Escuelas Tae Kwon Do) hasta Sala de Prensa'],
            ]),
            $prepartido([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Estadio - Sector Palco y Prensa',
                'nombre' => 'Limpieza prepartido de Palco y Prensa', 'tipo' => 'Limpieza',
                'prioridad' => 'alta',
                'protocolo' => 'Limpieza profunda de graderíos de Palco, baños, gradas, butacas de Palco y cabinas radiales.',
                'detalles' => ['Horario: 24 h antes del evento (plan prepartido)', 'Tramo: Palco y Prensa'],
            ]),
            $diaria([
                'responsable' => 'Cesar Espinoza', 'instalacion' => 'Áreas bajo intervención edilicia',
                'nombre' => 'Apoyo en obras y fumigación de la pista – Cesar Espinoza', 'tipo' => 'Obras e infraestructura',
                'hora' => '11:30', 'duracion' => null, 'prioridad' => 'media',
                'protocolo' => 'Asistencia en trabajos de construcción, remodelación edilicia con Jhovanny Alverca y fumigación con fungicida en la pista atlética.',
                'detalles' => ['Horario: 11:30 en adelante (tarde)', 'Tramo: Pista atlética e intervención', 'Coordina: Jhovanny Alverca'],
            ]),

            // Carlos Sotomayor
            $diaria([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Área de Presidencia',
                'nombre' => 'Limpieza de las oficinas de Presidencia', 'tipo' => 'Limpieza',
                'hora' => '08:00', 'duracion' => 120, 'prioridad' => 'alta',
                'protocolo' => 'Limpieza integral, acondicionamiento y desinfección de las oficinas de Presidencia.',
                'detalles' => ['Tramo: Oficinas Presidencia'],
            ]),
            $diaria([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Oficinas Administrativas',
                'nombre' => 'Limpieza de baños, pasillos y basureros administrativos', 'tipo' => 'Limpieza',
                'hora' => '10:00', 'duracion' => 60, 'prioridad' => 'media',
                'protocolo' => 'Limpieza de baños y pasillos administrativos; recolección y evacuación de basureros.',
                'detalles' => ['Tramo: Pasillos y baños administrativos'],
            ]),
            $miercoles([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Coliseos de Gimnasia y Lucha',
                'nombre' => 'Mantenimiento integral de coliseos – Carlos Sotomayor', 'tipo' => 'Limpieza',
                'duracion' => 180, 'prioridad' => 'media',
                'protocolo' => 'Mantenimiento integral, barrido y desinfección de coliseos especializados (Gimnasia Artística/Rítmica y Lucha).',
                'detalles' => ['Horario: jornada de los miércoles', 'Tramo: Coliseos especializados'],
            ]),
            $diaria([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Pasillos Exteriores y Accesos',
                'nombre' => 'Barrido de pasillos y accesos – Carlos Sotomayor', 'tipo' => 'Limpieza',
                'hora' => null, 'duracion' => null, 'prioridad' => 'alta',
                'protocolo' => 'Barrido integral de pasillos, accesos de público y corredores de prensa.',
                'detalles' => ['Horario: durante la jornada', 'Tramo: Desde la entrada de la ambulancia hasta Sala de Prensa'],
            ]),
            $prepartido([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Estadio - Sector Palco y Prensa',
                'nombre' => 'Limpieza prepartido de General Norte y General Sur', 'tipo' => 'Limpieza',
                'prioridad' => 'alta',
                'protocolo' => 'Limpieza profunda de graderíos de la General Norte y General Sur y baños. (Solicitar apoyo al equipo si la carga operativa lo requiere).',
                'detalles' => ['Horario: 24 h antes del evento (plan prepartido)', 'Tramo: General Norte y General Sur'],
            ]),
            $diaria([
                'responsable' => 'Carlos Sotomayor', 'instalacion' => 'Áreas bajo intervención edilicia',
                'nombre' => 'Apoyo en obras y recolección en la pista – Carlos Sotomayor', 'tipo' => 'Obras e infraestructura',
                'hora' => '11:00', 'duracion' => null, 'prioridad' => 'media',
                'protocolo' => 'Asistencia en trabajos de construcción y remodelación con Jhovanny Alverca, así como el recogido de todos los tachos de basura de todo alrededor de la pista atlética.',
                'detalles' => ['Horario: 11:00 en adelante (tarde)', 'Tramo: Pista atlética e infraestructura', 'Coordina: Jhovanny Alverca'],
            ]),

            // Jhovanny Alverca
            $diaria([
                'responsable' => 'Jhovanny Alverca', 'instalacion' => 'Escenarios Generales / Estadio',
                'nombre' => 'Construcción, albañilería y pintura de escenarios', 'tipo' => 'Obras e infraestructura',
                'hora' => '08:00', 'duracion' => 180, 'prioridad' => 'alta',
                'protocolo' => 'Construcción, albañilería, resane y pintura de escenarios deportivos según necesidades prioritarias.',
                'detalles' => ['Tramo: Escenarios Generales', 'Trabajo individual'],
            ]),
            $diaria([
                'responsable' => 'Jhovanny Alverca', 'instalacion' => 'Áreas bajo intervención edilicia',
                'nombre' => 'Arreglos de infraestructura y pintura edilicia', 'tipo' => 'Obras e infraestructura',
                'hora' => '11:00', 'duracion' => 30, 'prioridad' => 'alta',
                'protocolo' => 'Ejecución de arreglos de infraestructura general y pintura edilicia.',
                'detalles' => ['Tramo: Áreas en intervención', 'Apoyo: Cesar Espinoza'],
            ]),
            $diaria([
                'responsable' => 'Jhovanny Alverca', 'instalacion' => 'Escenarios y Áreas Especiales',
                'nombre' => 'Reparaciones y arreglos eléctricos en coliseos', 'tipo' => 'Mantenimiento',
                'hora' => '13:00', 'duracion' => 120, 'prioridad' => 'alta',
                'protocolo' => 'Obras de reparación, arreglos eléctricos e intervención en Coliseo de Gimnasia y Coliseo de Lucha.',
                'detalles' => ['Tramo: Coliseos Gimnasia y Lucha', 'Apoyo: Klever Jiménez y Carlos Sotomayor'],
            ]),
            $diaria([
                'responsable' => 'Jhovanny Alverca', 'instalacion' => 'Escenarios en Intervención Mayor',
                'nombre' => 'Reparaciones integrales y obras civiles', 'tipo' => 'Obras e infraestructura',
                'hora' => '15:00', 'duracion' => 180, 'prioridad' => 'alta',
                'protocolo' => 'Reparaciones integrales, pintura, mantenimiento eléctrico y obras civiles continuas.',
                'detalles' => ['Tramo: Obras civiles continuas', 'Apoyo: todo el personal'],
            ]),
            $prepartido([
                'responsable' => 'Jhovanny Alverca', 'instalacion' => 'Graderíos Tribuna Sur y Tribuna Norte',
                'nombre' => 'Limpieza prepartido de las Tribunas Sur y Norte', 'tipo' => 'Limpieza',
                'prioridad' => 'alta',
                'protocolo' => 'Aseo integral, barrido profundo y preparación de los graderíos de Tribuna Sur y Tribuna Norte.',
                'detalles' => ['Horario: 24 h antes del evento (plan prepartido)', 'Tramo: Tribuna Sur y Tribuna Norte'],
            ]),
        ];
    }
}
