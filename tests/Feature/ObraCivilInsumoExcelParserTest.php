<?php

namespace Tests\Feature;

use App\Models\ObraCivilInsumo;
use App\Models\ObraCivilInsumoImport;
use App\Services\ObraCivilInsumoExcelParser;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ObraCivilInsumoExcelParserTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('pdo_sqlite') || !class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Requiere pdo_sqlite y ZIP.');
        }

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE obras (id INTEGER PRIMARY KEY, deleted_at DATETIME)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY)');
        DB::table('obras')->insert(['id' => 1]);
        (require database_path('migrations/2026_08_18_000001_create_obra_civil_insumos_tables.php'))->up();
    }

    public function test_the_two_column_layouts_import_and_replace_the_same_material(): void
    {
        $legacy = $this->newImport();
        $result = $this->parseRows($legacy, [
            ['Código', 'Concepto', 'Unidad', 'Cantidad', '', 'Precio unitario', 'Importe', '% Incidencia'],
            ['', 'MATERIALES'],
            ['0400', 'Agua', 'M3', '10', '', '50', '500', '0.5%'],
        ]);

        $this->assertSame(500.0, $result['importe']);
        $original = ObraCivilInsumo::query()->sole();
        $this->assertSame('0400', $original->codigo);
        $this->assertSame('0.500000', $original->incidencia);

        $e7 = $this->newImport();
        $result = $this->parseRows($e7, [
            ['Listado de insumos'],
            ['Código', 'Concepto', 'Unidad', 'Cantidad', 'Precio', 'Importe', '% Incidencia'],
            ['', 'MATERIALES'],
            ['0400', 'Agua', 'M3', '1372.559', '50', '68627.95', '0.00287930573334775'],
            ['', 'para obra', '', '0', '0', '0', '0'],
            ['', 'TOTAL MATERIALES', '', '', '', '68627.95'],
            ['', 'MATERIALES', '', '', '', '68627.95'],
            ['', '', '', '', '', '68627.95'],
            ['99', 'Notas al pie'],
        ]);

        $this->assertSame(1, $result['insumos']);
        $this->assertSame(68627.95, $result['importe']);
        $this->assertSame([], $result['warnings']);
        $this->assertSame('replaced', $legacy->fresh()->status);
        $this->assertSame('imported', $e7->fresh()->status);
        $material = ObraCivilInsumo::query()->sole();
        $this->assertSame($original->id, $material->id);
        $this->assertSame($e7->id, $material->obra_civil_insumo_import_id);
        $this->assertSame('Agua para obra', $material->concepto);
        $this->assertSame('50.0000', $material->precio_unitario);
        $this->assertSame('0.287931', $material->incidencia);
    }

    public function test_an_empty_catalog_leaves_the_active_import_in_place(): void
    {
        $previous = $this->newImport();
        $header = ['Código', 'Concepto', 'Unidad', 'Cantidad', 'Precio', 'Importe'];
        $this->parseRows($previous, [$header, ['', 'MATERIALES'], ['01', 'Material', 'PZA', '1', '25', '25']]);

        try {
            $this->parseRows($this->newImport(), [$header, ['', 'MATERIALES']]);
            $this->fail('Una carga sin insumos debe rechazarse.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('no contiene renglones', $exception->getMessage());
        }

        $this->assertSame('imported', $previous->fresh()->status);
        $this->assertTrue(ObraCivilInsumo::query()->sole()->is_active);
    }

    public function test_workbook_detection_distinguishes_an_insumos_sheet_from_a_catalog(): void
    {
        $rows = [['Código', 'Concepto', 'Unidad', 'Cantidad', 'Precio', 'Importe', '% Incidencia']];
        $parser = app(ObraCivilInsumoExcelParser::class);

        $this->assertTrue($this->withWorkbook($rows, 'Insumos', $parser->isInsumosWorkbook(...)));
        $this->assertFalse($this->withWorkbook($rows, 'CATALOGO', $parser->isInsumosWorkbook(...)));
    }

    private function newImport(): ObraCivilInsumoImport
    {
        return ObraCivilInsumoImport::create(['obra_id' => 1, 'filename' => 'insumos.xlsx', 'status' => 'processing']);
    }

    private function parseRows(ObraCivilInsumoImport $import, array $rows): array
    {
        return $this->withWorkbook($rows, 'Insumos', fn (string $path) => app(ObraCivilInsumoExcelParser::class)->parse($import, $path));
    }

    private function withWorkbook(array $rows, string $sheetName, callable $read): mixed
    {
        $path = tempnam(sys_get_temp_dir(), 'insumos-');
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path, ZipArchive::OVERWRITE));
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $sheetName . '" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>');

            $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $index => $values) {
                $row = $index + 1;
                $sheet .= '<row r="' . $row . '">';
                foreach ($values as $column => $value) {
                    $cell = chr(ord('A') + $column) . $row;
                    $sheet .= '<c r="' . $cell . '" t="inlineStr"><is><t>'
                        . htmlspecialchars($value, ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet . '</sheetData></worksheet>');
            $zip->close();

            return $read($path);
        } finally {
            unlink($path);
        }
    }
}
