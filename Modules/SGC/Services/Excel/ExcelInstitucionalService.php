<?php

declare(strict_types=1);

namespace Modules\SGC\Services\Excel;

use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Genera los archivos Excel (.xlsx) del SGC con logo, colores del SENA
 * y los datos en una tabla con filtros.
 */
final class ExcelInstitucionalService
{
    public const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const VERDE = '39A900';

    private const AZUL = '00304D';

    private const FILA_ENCABEZADO = 8;

    private const ANCHO_MIN = 14;

    private const ANCHO_MAX = 45;

    /**
     * @param  array<int, string>  $columnas
     * @param  iterable<array<mixed>>  $filas
     * @param  array<string, mixed>  $datos  Información del reporte, por ejemplo el período
     * @param  array<string, mixed>  $indicadores
     * @param  bool  $conTotales  Indica si la última fila contiene los totales
     */
    public function generar(
        string $titulo,
        array $columnas,
        iterable $filas,
        array $datos = [],
        array $indicadores = [],
        bool $conTotales = false,
    ): string {
        $libro = new Spreadsheet;

        try {
            $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
            $libro->getProperties()->setTitle($titulo)->setCreator('SGC - SENA');

            $hoja = $libro->getActiveSheet()->setTitle('Reporte');
            $ultimaColumna = Coordinate::stringFromColumnIndex(count($columnas));

            $this->encabezado($hoja, $ultimaColumna, $titulo, $datos, $indicadores);
            $ultimaFila = $this->datos($hoja, $columnas, $filas);
            $this->tabla($hoja, $ultimaColumna, $ultimaFila, $conTotales);
            $this->impresion($hoja, $ultimaColumna, $ultimaFila);

            return $this->contenido($libro);
        } finally {
            // Libera las referencias circulares de PhpSpreadsheet.
            $libro->disconnectWorksheets();
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, mixed>  $indicadores
     */
    private function encabezado(Worksheet $hoja, string $ultima, string $titulo, array $datos, array $indicadores): void
    {
        $datos += [
            'Generado' => now()->timezone('America/Bogota')->format('d/m/Y H:i'),
            'Generado por' => auth()->user()?->nombre_completo ?? 'Sistema SGC',
        ];

        $textos = [
            'B1' => config('sgc.reportes.institucion'),
            'B2' => config('sgc.reportes.centro'),
            'B3' => 'Sistema de Gestión de Calidad (SGC)',
            'A4' => mb_strtoupper($titulo),
            'A5' => $this->unir($datos),
            'A6' => $this->unir($indicadores),
        ];

        foreach ($textos as $celda => $texto) {
            $hoja->setCellValueExplicit($celda, (string) $texto, DataType::TYPE_STRING);
            $hoja->mergeCells($celda.':'.$ultima.substr($celda, 1));
        }

        foreach ([1 => 26, 2 => 20, 3 => 20, 4 => 28, 5 => 30, 6 => 30, 7 => 8] as $fila => $alto) {
            $hoja->getRowDimension($fila)->setRowHeight($alto);
        }

        $hoja->getStyle("A1:{$ultima}6")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $hoja->getStyle("A1:{$ultima}3")->getFont()->getColor()->setRGB(self::AZUL);
        $hoja->getStyle('B1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::VERDE);
        $hoja->getStyle('B2')->getFont()->setBold(true)->setSize(11);
        $hoja->getStyle("A4:{$ultima}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::AZUL]],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::VERDE]]],
        ]);
        $hoja->getStyle("A6:{$ultima}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::AZUL]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EAF6E3']],
        ]);
        $hoja->getRowDimension(6)->setVisible($indicadores !== []);

        $logo = public_path(config('sgc.reportes.logo_ruta'));
        if (is_file($logo)) {
            $imagen = new Drawing;
            $imagen->setName('Logo SENA')->setDescription('Logo SENA')->setPath($logo)
                ->setHeight(78)->setCoordinates('A1')->setOffsetX(12)->setOffsetY(4)
                ->setWorksheet($hoja);
        }
    }

    /**
     * Escribe los datos, ajusta el ancho de las columnas y devuelve la última fila.
     *
     * @param  array<int, string>  $columnas
     * @param  iterable<array<mixed>>  $filas
     */
    private function datos(Worksheet $hoja, array $columnas, iterable $filas): int
    {
        $anchos = [];
        $numeroFila = self::FILA_ENCABEZADO;

        foreach ($columnas as $i => $columna) {
            $hoja->setCellValueExplicit([$i + 1, $numeroFila], $columna, DataType::TYPE_STRING);
            $anchos[$i] = mb_strlen($columna) + 5; // Espacio para el botón del filtro
        }

        foreach ($filas as $fila) {
            $numeroFila++;
            foreach (array_values($fila) as $i => $valor) {
                $this->escribir($hoja, $i + 1, $numeroFila, $valor);
                $anchos[$i] = max($anchos[$i], mb_strlen((string) $valor) + 2);
            }
        }

        foreach ($anchos as $i => $ancho) {
            $hoja->getColumnDimensionByColumn($i + 1)->setWidth(min(max($ancho, self::ANCHO_MIN), self::ANCHO_MAX));
        }

        return $numeroFila;
    }

    /**
     * Guarda números y fechas con su tipo real. El resto va como texto,
     * para que Excel nunca lo ejecute como fórmula.
     */
    private function escribir(Worksheet $hoja, int $columna, int $fila, mixed $valor): void
    {
        if (is_int($valor) || is_float($valor)) {
            $hoja->setCellValueExplicit([$columna, $fila], $valor, DataType::TYPE_NUMERIC);
            $this->centrar($hoja, $columna, $fila);

            return;
        }

        $texto = (string) $valor;
        $formatos = ['d/m/Y' => 'dd/mm/yyyy', 'd/m/Y H:i' => 'dd/mm/yyyy hh:mm', 'd/m/Y H:i:s' => 'dd/mm/yyyy hh:mm:ss'];

        foreach ($formatos as $formato => $formatoExcel) {
            $fecha = DateTimeImmutable::createFromFormat('!'.$formato, $texto);
            if ($fecha && $fecha->format($formato) === $texto) {
                $hoja->setCellValueExplicit([$columna, $fila], Date::PHPToExcel($fecha), DataType::TYPE_NUMERIC);
                $hoja->getStyle([$columna, $fila])->getNumberFormat()->setFormatCode($formatoExcel);
                $this->centrar($hoja, $columna, $fila);

                return;
            }
        }

        $hoja->setCellValueExplicit([$columna, $fila], $texto, DataType::TYPE_STRING);
    }

    private function centrar(Worksheet $hoja, int $columna, int $fila): void
    {
        $hoja->getStyle([$columna, $fila])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function tabla(Worksheet $hoja, string $ultima, int $ultimaFila, bool $conTotales): void
    {
        $inicio = self::FILA_ENCABEZADO;
        $primera = $inicio + 1;
        // Los totales quedan fuera de la tabla para que no se mezclen al ordenar o filtrar.
        $finTabla = $conTotales ? $ultimaFila - 1 : $ultimaFila;

        $hoja->getStyle("A{$inicio}:{$ultima}{$ultimaFila}")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $hoja->getStyle("A{$inicio}:{$ultima}{$inicio}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '007832']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $hoja->getRowDimension($inicio)->setRowHeight(30);

        if ($finTabla >= $primera) {
            $hoja->addTable((new Table("A{$inicio}:{$ultima}{$finTabla}", 'DatosSGC'))
                ->setStyle((new TableStyle)->setTheme(TableStyle::TABLE_STYLE_NONE)));

            // El formato condicional mantiene las franjas al ordenar.
            $franja = (new Conditional)->setConditionType(Conditional::CONDITION_EXPRESSION)
                ->addCondition('MOD(ROW(),2)=0');
            $franja->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('F1F9EC');
            $hoja->getStyle("A{$primera}:{$ultima}{$finTabla}")->setConditionalStyles([$franja]);
        }

        if ($conTotales) {
            $hoja->getStyle("A{$ultimaFila}:{$ultima}{$ultimaFila}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => self::AZUL]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDF0D2']],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::VERDE]]],
            ]);
        }

        $hoja->freezePane("A{$primera}");
        $hoja->setSelectedCell("A{$primera}");
    }

    private function impresion(Worksheet $hoja, string $ultima, int $ultimaFila): void
    {
        $hoja->setShowGridlines(false);
        $hoja->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd(self::FILA_ENCABEZADO, self::FILA_ENCABEZADO)
            ->setPrintArea("A1:{$ultima}{$ultimaFila}");
        $hoja->getPageMargins()->setTop(0.4)->setBottom(0.7)->setLeft(0.4)->setRight(0.4);

        // En los pies de Excel, "&" inicia un código y debe duplicarse para mostrarse.
        $pie = str_replace('&', '&&', (string) config('sgc.reportes.pie_pagina'));
        $hoja->getHeaderFooter()->setOddFooter("&L&8{$pie}&R&8Página &P de &N");
    }

    /** @param  array<string, mixed>  $valores */
    private function unir(array $valores): string
    {
        return collect($valores)
            ->map(fn ($valor, $nombre) => "{$nombre}: {$valor}")
            ->implode('   |   ');
    }

    private function contenido(Spreadsheet $libro): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'sgc');
        if ($ruta === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de Excel.');
        }

        try {
            (new Xlsx($libro))->save($ruta);

            return (string) file_get_contents($ruta);
        } finally {
            @unlink($ruta);
        }
    }
}
