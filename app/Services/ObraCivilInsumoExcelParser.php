<?php

namespace App\Services;

use App\Models\Obra;
use App\Models\ObraCivilInsumo;
use App\Models\ObraCivilInsumoImport;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

class ObraCivilInsumoExcelParser
{
    private array $sharedStrings = [];

    public function parse(ObraCivilInsumoImport $import, string $path): array
    {
        $sheet = $this->readWorkbook($path);
        if (!$sheet) {
            throw new RuntimeException('No se encontró una hoja con los encabezados Código, Concepto, Unidad, Cantidad y Precio.');
        }

        return $this->importRows($import, $sheet['rows'], $sheet['name'], $sheet['header']);
    }

    public function isInsumosWorkbook(string $path): bool
    {
        try {
            return $this->readWorkbook($path, standalone: true) !== null;
        } catch (RuntimeException|\ErrorException) {
            return false;
        }
    }

    private function readWorkbook(string $path, bool $standalone = false): ?array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extension ZIP de PHP no esta disponible para leer archivos Excel.');
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo Excel.');
        }

        try {
            $this->sharedStrings = $this->readSharedStrings($zip);
            $sheets = $this->workbookSheets($zip);
            if ($standalone && collect($sheets)->contains(fn (array $sheet) => $this->normalizeHeader($sheet['name']) === 'CATALOGO')) {
                return null;
            }

            return $this->findSheetWithHeader($zip, $sheets, $standalone);
        } finally {
            $zip->close();
        }
    }

    private function findSheetWithHeader(ZipArchive $zip, array $sheets, bool $standalone): ?array
    {
        foreach ($sheets as $sheet) {
            $rows = $this->readRows($zip, $sheet['path']);
            $header = $this->findHeader($rows);

            if ($header !== null && (!$standalone || isset($header['columns']['incidencia']))) {
                return [
                    'name' => $sheet['name'],
                    'rows' => $rows,
                    'header' => $header,
                ];
            }
        }

        return null;
    }

    private function workbookSheets(ZipArchive $zip): array
    {
        $workbook = $this->xmlFromZip($zip, 'xl/workbook.xml');
        $rels = $this->xmlFromZip($zip, 'xl/_rels/workbook.xml.rels');
        $relationTargets = [];

        foreach ($rels->Relationship as $relationship) {
            $attrs = $relationship->attributes();
            $relationTargets[(string) $attrs['Id']] = (string) $attrs['Target'];
        }

        $workbook->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheets = $workbook->xpath('//main:sheets/main:sheet') ?: [];
        $result = [];

        foreach ($sheets as $sheet) {
            $attrs = $sheet->attributes();
            $relAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $target = $relationTargets[(string) $relAttrs['id']] ?? null;

            if (!$target) {
                continue;
            }

            $result[] = [
                'name' => (string) $attrs['name'],
                'path' => $this->normalizeWorkbookTarget($target),
            ];
        }

        return $result ?: [
            ['name' => 'sheet1', 'path' => 'xl/worksheets/sheet1.xml'],
        ];
    }

    private function readRows(ZipArchive $zip, string $sheetPath): array
    {
        $sheet = $this->xmlFromZip($zip, $sheetPath);
        $sheet->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $sheet->xpath('//main:sheetData/main:row') ?: [];
        $rows = [];

        foreach ($rowNodes as $rowNode) {
            $rowNumber = (int) ($rowNode->attributes()['r'] ?? 0);
            $cells = [];

            foreach ($rowNode->c as $cell) {
                $attrs = $cell->attributes();
                $reference = (string) ($attrs['r'] ?? '');
                $column = preg_replace('/\d+/', '', $reference);

                if (!$column) {
                    continue;
                }

                $cells[$column] = $this->cellValue($cell, (string) ($attrs['t'] ?? ''));
            }

            if ($cells) {
                $rows[] = [
                    'row' => $rowNumber,
                    'cells' => $cells,
                ];
            }
        }

        return $rows;
    }

    private function importRows(ObraCivilInsumoImport $import, array $rows, string $sheetName, array $header): array
    {
        $columns = $header['columns'];
        $currentTipo = null;
        $current = null;
        $items = [];
        $warnings = [];
        $seen = [];

        foreach ($rows as $row) {
            $rowNumber = $row['row'];

            if ($rowNumber <= $header['row']) {
                continue;
            }

            $values = array_map(fn (string $column) => $row['cells'][$column] ?? null, $columns);
            $codigo = $this->text($values['codigo']);
            $concepto = $this->text($values['concepto']);
            $unidad = $this->text($values['unidad']);
            $cantidad = $this->number($values['cantidad']);
            $precio = $this->number($values['precio']);
            $importe = $this->number($values['importe'] ?? null);
            $incidencia = $this->percent($values['incidencia'] ?? null);

            if ($this->isEmptyRow($codigo, $concepto, $unidad, $cantidad, $precio, $importe)) {
                continue;
            }

            $etiqueta = $this->normalizeHeader($concepto);
            if ($codigo === '' && $unidad === '' && $cantidad === null && $precio === null) {
                if (in_array($etiqueta, ['TOTAL', 'TOTAL GENERAL', 'GRAN TOTAL', 'TOTAL DE INSUMOS'], true)
                    || ($etiqueta === '' && $importe !== null && ($items !== [] || $current !== null))) {
                    break;
                }

                if ($importe !== null || preg_match('/^(SUBTOTAL|TOTAL)\b/', $etiqueta)) {
                    $this->pushCurrent($items, $current);
                    continue;
                }
            }

            $categoria = $this->knownCategory($concepto);
            if ($codigo === '' && $categoria !== null) {
                $this->pushCurrent($items, $current);
                $currentTipo = $categoria;
                continue;
            }

            if ($this->isValidInsumoRow($codigo, $concepto, $unidad, $cantidad, $precio)) {
                $this->pushCurrent($items, $current);
                $key = $currentTipo . ':' . $this->normalizeHeader($codigo);
                if (isset($seen[$key])) {
                    throw new RuntimeException("Fila {$rowNumber}: código de insumo duplicado {$codigo}.");
                }
                $seen[$key] = true;

                $calculated = round(($cantidad ?? 0) * ($precio ?? 0), 2);

                if ($importe !== null && abs($importe - $calculated) > 0.01) {
                    $warnings[] = "Fila {$rowNumber}: importe importado distinto al calculado para {$codigo}.";
                }

                $current = [
                    'obra_civil_insumo_import_id' => $import->id,
                    'obra_id' => $import->obra_id,
                    'tipo' => $currentTipo,
                    'codigo' => $codigo,
                    'concepto' => $concepto,
                    'unidad' => $unidad ?: null,
                    'cantidad_presupuestada' => $cantidad ?? 0,
                    'precio_unitario' => $precio ?? 0,
                    'importe_importado' => $importe ?? $calculated,
                    'importe_calculado' => $calculated,
                    'incidencia' => $incidencia,
                    'source_row' => $rowNumber,
                    'sort_order' => count($items) + 1,
                    'is_active' => true,
                    'metadata' => [
                        'source' => 'excel',
                    ],
                ];
                continue;
            }

            if ($codigo === '' && $concepto !== '' && $unidad === '' && $current !== null
                && ($cantidad ?? 0.0) === 0.0 && ($precio ?? 0.0) === 0.0 && ($importe ?? 0.0) === 0.0) {
                $current['concepto'] = trim($current['concepto'] . ' ' . $concepto);
                continue;
            }

            $warnings[] = "Fila {$rowNumber}: renglon omitido.";
        }

        $this->pushCurrent($items, $current);
        if ($items === []) {
            throw new RuntimeException('El archivo no contiene renglones de insumos válidos.');
        }

        $totalsByType = collect($items)->countBy('tipo');
        $summary = [
            'insumos' => count($items),
            'materiales' => (int) ($totalsByType->get('material') ?? 0),
            'mano_obra' => (int) ($totalsByType->get('mano_obra') ?? 0),
            'equipo_herramienta' => (int) ($totalsByType->get('equipo_herramienta') ?? 0),
            'importe' => round(collect($items)->sum('importe_importado'), 2),
            'warnings' => $warnings,
        ];

        DB::transaction(function () use ($import, $items, $summary, $sheetName, $header) {
            Obra::query()->whereKey($import->obra_id)->lockForUpdate()->firstOrFail();

            ObraCivilInsumo::query()->where('obra_id', $import->obra_id)
                ->where('is_active', true)->update(['is_active' => false]);

            foreach ($items as $item) {
                ObraCivilInsumo::updateOrCreate([
                    'obra_id' => $import->obra_id,
                    'tipo' => $item['tipo'],
                    'codigo' => $item['codigo'],
                ], $item);
            }

            ObraCivilInsumoImport::query()->where('obra_id', $import->obra_id)
                ->whereKeyNot($import->id)->where('status', 'imported')->update(['status' => 'replaced']);

            $import->update([
                'sheet_name' => $sheetName,
                'status' => 'imported',
                'total_insumos' => $summary['insumos'],
                'total_materiales' => $summary['materiales'],
                'total_mano_obra' => $summary['mano_obra'],
                'total_equipo_herramienta' => $summary['equipo_herramienta'],
                'total_importe' => $summary['importe'],
                'metadata' => array_merge($import->metadata ?? [], [
                    'parser_status' => 'parsed',
                    'header_row' => $header['row'],
                    'warnings' => $summary['warnings'],
                ]),
            ]);
        }, 3);

        return $summary;
    }

    private function pushCurrent(array &$items, ?array &$current): void
    {
        if ($current === null) {
            return;
        }

        $items[] = $current;
        $current = null;
    }

    private function findHeader(array $rows): ?array
    {
        $required = ['codigo', 'concepto', 'unidad', 'cantidad', 'precio'];
        foreach ($rows as $row) {
            $columns = [];
            foreach ($row['cells'] as $column => $value) {
                $field = match ($this->normalizeHeader($value)) {
                    'CODIGO' => 'codigo',
                    'CONCEPTO', 'DESCRIPCION' => 'concepto',
                    'UNIDAD' => 'unidad',
                    'CANTIDAD' => 'cantidad',
                    'PRECIO', 'PRECIO UNITARIO', 'P. UNITARIO', 'P.U.', 'P. U.', 'PU' => 'precio',
                    'IMPORTE', 'IMPORTE TOTAL' => 'importe',
                    '% INCIDENCIA', '% DE INCIDENCIA', 'INCIDENCIA', 'PORCENTAJE DE INCIDENCIA' => 'incidencia',
                    default => null,
                };
                if ($field !== null) {
                    $columns[$field] ??= $column;
                }
            }

            if (array_diff($required, array_keys($columns)) === []) {
                return ['row' => $row['row'], 'columns' => $columns];
            }
        }

        return null;
    }

    private function isValidInsumoRow(string $codigo, string $concepto, string $unidad, ?float $cantidad, ?float $precio): bool
    {
        return $codigo !== ''
            && $concepto !== ''
            && $unidad !== ''
            && $cantidad !== null
            && $precio !== null;
    }

    private function knownCategory(string $value): ?string
    {
        $normalized = $this->normalizeHeader($value);

        return match ($normalized) {
            'MATERIALES' => 'material',
            'MANO DE OBRA' => 'mano_obra',
            'EQUIPO Y HERRAMIENTA', 'EQUIPO HERRAMIENTA' => 'equipo_herramienta',
            default => null,
        };
    }

    private function isEmptyRow(string $codigo, string $concepto, string $unidad, ?float $cantidad, ?float $precio, ?float $importe): bool
    {
        return $codigo === ''
            && $concepto === ''
            && $unidad === ''
            && $cantidad === null
            && $precio === null
            && $importe === null;
    }

    private function normalizeWorkbookTarget(string $target): string
    {
        $target = str_replace('\\', '/', $target);
        $target = ltrim($target, '/');

        if (str_starts_with($target, 'xl/')) {
            return $target;
        }

        return 'xl/' . $target;
    }

    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = simplexml_load_string($xml);
        $strings = [];

        foreach ($shared->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
                continue;
            }

            $value = '';
            foreach ($si->r as $run) {
                $value .= (string) $run->t;
            }
            $strings[] = $value;
        }

        return $strings;
    }

    private function cellValue(\SimpleXMLElement $cell, string $type): string
    {
        if ($type === 'inlineStr') {
            return trim((string) ($cell->is->t ?? ''));
        }

        $raw = trim((string) ($cell->v ?? ''));

        if ($type === 's') {
            return trim((string) ($this->sharedStrings[(int) $raw] ?? ''));
        }

        return $raw;
    }

    private function text(mixed $value): string
    {
        return trim((string) $value);
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = str_replace([',', '$', ' '], '', (string) $value);

        if ($clean === '' || $clean === '-') {
            return null;
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function percent(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = str_replace(['%', ',', ' '], '', (string) $value);

        if ($clean === '' || $clean === '-') {
            return null;
        }

        if (!is_numeric($clean)) {
            return null;
        }

        $number = (float) $clean;

        return $number <= 1 && !str_contains((string) $value, '%') ? $number * 100 : $number;
    }

    private function normalizeHeader(mixed $value): string
    {
        $text = trim((string) $value);
        $text = strtr($text, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ñ' => 'n', 'Ñ' => 'N',
        ]);

        return preg_replace('/\s+/', ' ', strtoupper($text)) ?: '';
    }

    private function xmlFromZip(ZipArchive $zip, string $path): \SimpleXMLElement
    {
        $xml = $zip->getFromName($path);

        if ($xml === false) {
            throw new RuntimeException("No se encontro {$path} dentro del archivo Excel.");
        }

        $document = simplexml_load_string($xml);

        if (!$document) {
            throw new RuntimeException("No se pudo leer {$path} dentro del archivo Excel.");
        }

        return $document;
    }
}
