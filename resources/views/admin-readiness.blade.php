<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Acceso confirmado · Escobare Lux</title>
    </head>
    <body>
        <main>
            <p>ESCOBARE LUX · ADMINISTRACIÓN</p>
            <h1>Acceso confirmado</h1>
            <p>Hola, {{ $administrator->name }}.</p>
            <p>Las pantallas con información real se habilitan al finalizar esta actualización.</p>
            <form action="{{ route('dashboard.logout') }}" method="POST">
                @csrf
                <button type="submit">Cerrar sesión</button>
            </form>
        </main>
    </body>
</html>
