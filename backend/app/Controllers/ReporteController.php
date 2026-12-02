<?php

namespace App\Controllers;

use App\Models\ReporteModel;
use App\Services\OperacionException;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $modelo = new ReporteModel();

            return $modelo->consultar($this->request->getGet());
        });
    }

    public function pdf()
    {
        try {
            $resultado = (new ReporteModel())->consultar($this->request->getGet());
            $html = view('reportes/pdf', [
                'sistema'   => 'Sistema Web de Gestión de Préstamos de Equipo Tecnológico',
                'titulo'    => $resultado['titulo'],
                'generado'  => date('Y-m-d H:i:s'),
                'filtros'   => $resultado['filtros'],
                'registros' => $resultado['registros'],
                'total'     => $resultado['total'],
            ]);

            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('letter', 'landscape');
            $dompdf->render();

            $canvas = $dompdf->getCanvas();
            $canvas->page_text(670, 580, 'Página {PAGE_NUM} de {PAGE_COUNT}', null, 9, [0.35, 0.4, 0.48]);

            $binario = $dompdf->output();
            $archivo = 'reporte-' . $resultado['tipo'] . '-' . date('Ymd-His') . '.pdf';

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $archivo . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($binario);
        } catch (OperacionException $e) {
            return $this->response
                ->setStatusCode($e->getCode() ?: 422)
                ->setJSON(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errores]);
        } catch (\Throwable $e) {
            log_message('error', '{exception}', ['exception' => $e]);

            return $this->response
                ->setStatusCode(500)
                ->setJSON(['success' => false, 'message' => 'No fue posible generar el reporte PDF.']);
        }
    }

    public function excel()
    {
        try {
            $resultado = (new ReporteModel())->consultar($this->request->getGet());
            $registros = $resultado['registros'];

            $spreadsheet = new Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle(mb_substr(ucfirst($resultado['tipo']), 0, 31));

            $sheet->setCellValue('A1', 'Sistema Web de Gestión de Préstamos de Equipo Tecnológico');
            $sheet->setCellValue('A2', $resultado['titulo']);
            $sheet->setCellValue('A3', 'Fecha de generación: ' . date('Y-m-d H:i:s'));

            $filtrosTexto = empty($resultado['filtros'])
                ? 'Sin filtros adicionales'
                : implode(' | ', array_map(
                    static fn ($k, $v) => str_replace('_', ' ', (string) $k) . ': ' . $v,
                    array_keys($resultado['filtros']),
                    array_values($resultado['filtros'])
                ));
            $sheet->setCellValue('A4', 'Filtros aplicados: ' . $filtrosTexto);

            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);

            $fila = 6;
            if (!empty($registros)) {
                $columnas = array_keys($registros[0]);
                foreach ($columnas as $idx => $col) {
                    $letra = Coordinate::stringFromColumnIndex($idx + 1);
                    $sheet->setCellValue($letra . $fila, ucfirst(str_replace('_', ' ', (string) $col)));
                }
                $ultimaCol = Coordinate::stringFromColumnIndex(count($columnas));
                $sheet->getStyle("A{$fila}:{$ultimaCol}{$fila}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '123C69']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);

                $fila++;
                foreach ($registros as $registro) {
                    foreach (array_values($registro) as $idx => $valor) {
                        $letra = Coordinate::stringFromColumnIndex($idx + 1);
                        $sheet->setCellValue($letra . $fila, $valor ?? '');
                    }
                    $fila++;
                }

                foreach (range(1, count($columnas)) as $colIdx) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($colIdx))->setAutoSize(true);
                }
            } else {
                $sheet->setCellValue('A6', 'No se encontraron registros para los filtros seleccionados.');
                $fila = 7;
            }

            $fila++;
            $sheet->setCellValue('A' . $fila, 'Total de registros: ' . $resultado['total']);
            $sheet->getStyle('A' . $fila)->getFont()->setBold(true);

            $stream = fopen('php://temp', 'r+');
            $writer = new Xlsx($spreadsheet);
            $writer->save($stream);
            rewind($stream);
            $binario = stream_get_contents($stream);
            fclose($stream);

            $archivo = 'reporte-' . $resultado['tipo'] . '-' . date('Ymd-His') . '.xlsx';

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $archivo . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($binario);
        } catch (OperacionException $e) {
            return $this->response
                ->setStatusCode($e->getCode() ?: 422)
                ->setJSON(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errores]);
        } catch (\Throwable $e) {
            log_message('error', '{exception}', ['exception' => $e]);

            return $this->response
                ->setStatusCode(500)
                ->setJSON(['success' => false, 'message' => 'No fue posible generar el reporte Excel.']);
        }
    }
}
