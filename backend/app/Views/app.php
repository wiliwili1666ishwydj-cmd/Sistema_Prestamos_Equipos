<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Préstamos de Equipo Tecnológico</title>
    <?php foreach ($cssFiles as $css): ?>
        <link rel="stylesheet" href="/dist/<?= esc(ltrim($css, '/')) ?>">
    <?php endforeach; ?>
</head>
<body>
    <div id="app">
        <?php if (empty($scriptFile)): ?>
            <div style="font-family: sans-serif; padding: 2rem; max-width: 640px; margin: 2rem auto;">
                <h1>Sistema de Préstamos de Equipo Tecnológico</h1>
                <p>La compilación de producción del frontend aún no se encuentra en <code>backend/public/dist</code>.</p>
                <p>Ejecuta <code>npm run build</code> dentro de <code>frontend/</code> o utiliza el servidor de desarrollo en <code>http://localhost:5173</code>.</p>
            </div>
        <?php endif; ?>
    </div>
    <?php if (!empty($scriptFile)): ?>
        <script type="module" src="/dist/<?= esc(ltrim($scriptFile, '/')) ?>"></script>
    <?php endif; ?>
</body>
</html>
