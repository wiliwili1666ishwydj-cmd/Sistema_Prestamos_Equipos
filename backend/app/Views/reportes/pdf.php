<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= esc($titulo) ?></title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 16px;
        }
        .header {
            border-bottom: 2px solid #123c69;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .sistema {
            font-size: 13px;
            font-weight: bold;
            color: #123c69;
        }
        .titulo {
            font-size: 15px;
            font-weight: bold;
            margin-top: 4px;
            color: #0f172a;
        }
        .meta {
            margin-top: 6px;
            font-size: 9px;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background-color: #123c69;
            color: #ffffff;
            text-align: left;
            padding: 6px 5px;
            font-size: 9px;
            border: 1px solid #0f3054;
        }
        td {
            padding: 5px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            word-wrap: break-word;
        }
        tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .total {
            margin-top: 12px;
            font-size: 11px;
            font-weight: bold;
            color: #123c69;
        }
        .vacio {
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            text-align: center;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="sistema"><?= esc($sistema) ?></div>
        <div class="titulo"><?= esc($titulo) ?></div>
        <div class="meta">
            <strong>Fecha de generación:</strong> <?= esc($generado) ?>
            &nbsp;|&nbsp;
            <strong>Filtros aplicados:</strong>
            <?php if (empty($filtros)): ?>
                Ninguno
            <?php else: ?>
                <?php
                $partes = [];
                foreach ($filtros as $clave => $valor) {
                    $partes[] = ucfirst(str_replace('_', ' ', (string) $clave)) . ': ' . $valor;
                }
                echo esc(implode(', ', $partes));
                ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($registros)): ?>
        <div class="vacio">No se encontraron registros para los filtros seleccionados.</div>
    <?php else: ?>
        <?php $columnas = array_keys($registros[0]); ?>
        <table>
            <thead>
                <tr>
                    <?php foreach ($columnas as $col): ?>
                        <th><?= esc(ucfirst(str_replace('_', ' ', (string) $col))) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registros as $fila): ?>
                    <tr>
                        <?php foreach ($columnas as $col): ?>
                            <td><?= esc((string) ($fila[$col] ?? '—')) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="total">Total de registros: <?= esc((string) $total) ?></div>
</body>
</html>
