# Cierre del piloto de metodología Tarevo

Fecha: 2026-12-23
Rama: `feat/tarevo-methodology-pilot`

## Objetivo y conclusión

Validar la aplicación de las skills Soffiweb en un monolito modular Laravel existente mediante cambios reales y controles ejecutables. El piloto aporta evidencia favorable para continuar con la centralización de las skills y un segundo ensayo de adopción progresiva en SoffiCaja. No certifica seguridad absoluta ni independencia de despliegue de los módulos.

## Evidencia

- Arquitectura organizada en Personal, Configuración y Operaciones.
- Pruebas de límites de dependencias, contratos públicos y DTO inmutables.
- Pruebas de snapshots públicos sin credenciales y rollback de creación de supervisor entre módulos.
- Casos HTTP de sesión y consulta de tareas; generación de tareas de rutinas mediante comando programado.
- Correcciones de sesiones, rotación de remember token, límites de login por cuenta y frecuencia, máximo de 20 fotos por tarea y frecuencia de escritura de bitácora. Cookie Secure habilitada en la imagen de producción.
- Suite PHP: 183 pruebas y 842 assertions aprobadas en la ejecución previa registrada en esta sesión.
- JavaScript: 2 archivos de prueba aprobados.
- `npm run build`: correcto, con advertencia de tamaño del bundle de Swagger.
- Pint y `git diff --check`: correctos.

Las skills de arquitectura, verificación y pruebas fueron leídas y aplicadas. Su mera disponibilidad no constituye prueba de aplicación; los controles anteriores son la evidencia observada. Las pruebas locales utilizan SQLite en memoria y almacenamiento simulado cuando corresponde.

## Pendientes separados del cierre metodológico

1. Verificar HTTPS, cookies y direcciones de proxies confiables en el despliegue; permanece `trustProxies('*')`.
2. Probar en PostgreSQL aislado la concurrencia de generación de tareas y del límite de evidencias.
3. Ampliar la regresión de sesión con login real, API y remember-me; la prueba actual de revocación prepara el hash anterior en la sesión. Revisar especialmente sesiones sin hash previo.
4. Observar el scheduler en el despliegue y recorrer los flujos principales en navegador con ambos roles.
5. Actualizar el README: arquitectura modular, versión de Soffi UI y uso actual de Vite.

## Límites y siguiente fase

Los módulos comparten aplicación, base de datos y transacciones. Los contratos reducen acoplamiento, pero no constituyen microservicios; algunas reglas públicas de validación dependen de Laravel.

La siguiente fase separará las reglas reutilizables de las decisiones de cada proyecto, hará explícita la adopción progresiva y publicará versiones controladas de las skills. La instalación en SoffiCaja se hará en otra rama, tras revisar su estado inicial, sin exigir una refactorización completa.

## Preparación del merge

Destino previsto: `main`. Título propuesto: “Valida el piloto de metodología Soffiweb y los límites modulares de Tarevo”.

El merge integra la metodología, módulos, contratos, API de sesión y tareas, y las correcciones con sus pruebas. Los pendientes anteriores permanecen abiertos y no se presentan como validación de producción.
