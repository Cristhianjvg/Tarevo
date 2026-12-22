<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarevo — documentación HTTP</title>
    @vite('resources/js/swagger.js')
</head>
<body>
    <div id="swagger-ui"
         data-spec-url="{{ route('api.docs.spec') }}"
         data-session-url="{{ route('api.v1.sesion.show') }}"></div>
</body>
</html>
