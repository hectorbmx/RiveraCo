<?php

namespace App\Services\Maquinas;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class GiraldaBoteImportador
{
    public function leer(string $path): array
    {
        $reader = IOFactory::createReader(IOFactory::identify($path, ['Xls', 'Xlsx']));
        $reader->setReadDataOnly(true);
        $libro = $reader->load($path);

        try {
            $filas = [];
            foreach ($libro->getWorksheetIterator() as $hoja) {
                if (str_contains($this->normalizar($hoja->getTitle()), 'BOTES BORES')) {
                    $filas = $this->filas($hoja->rangeToArray('A1:K'.min(1000, $hoja->getHighestDataRow()), null, false, false));
                    break;
                }
            }
            if ($filas === []) {
                throw ValidationException::withMessages(['archivo' => 'El archivo debe contener la hoja BOTES BORES con registros válidos.']);
            }

            return $filas;
        } finally {
            $libro->disconnectWorksheets();
        }
    }

    private function filas(array $filas): array
    {
        $registros = [];
        $tipo = null;
        foreach ($filas as $index => $fila) {
            [$codigo, $abre, $dientes, $diametro, $tipoDiente, $altura, $rima, $procedencia, $ubicacion, $nota, $nota2] = $fila;
            $titulo = $this->normalizar(implode(' ', [$codigo, $dientes]));
            $grupo = match (true) {
                str_contains($titulo, 'INVENTARIO DE BOTES DE CAMPANA') => 'campana',
                str_contains($titulo, 'INVENTARIO DE BOTES DE PERFORACION') => 'perforacion',
                str_contains($titulo, 'INVENTARIO DE AUGER') => 'auger',
                $titulo === 'COREL GRAB' => 'corel_grab',
                $titulo === 'COREL BARREL' => 'corel_barrel',
                default => null,
            };
            if ($grupo) {
                $tipo = $grupo;
                continue;
            }
            if (! $tipo || ! preg_match('/\d/', (string) $codigo)) {
                continue;
            }

            $datosCortos = in_array($tipo, ['auger', 'corel_grab', 'corel_barrel'], true);
            $observaciones = collect([$nota, $nota2])->filter()->values();
            foreach (['Apertura' => $abre, 'Diámetro' => $diametro, 'Altura' => $altura] as $label => $valor) {
                if ($valor !== null && $valor !== '' && ! is_numeric($valor)) {
                    $observaciones->push($label.' en Excel: '.$valor);
                }
            }

            $registros[] = [
                'fila' => $index + 1,
                'codigo' => $this->normalizar((string) $codigo),
                'tipo' => $tipo,
                'apertura_m' => is_numeric($abre) ? $abre : null,
                'diametro_m' => is_numeric($diametro) ? $diametro : null,
                'altura_m' => is_numeric($altura) ? $altura : null,
                'numero_dientes' => is_numeric($dientes) ? (int) $dientes : null,
                'tipo_diente' => filled($tipoDiente) ? trim((string) $tipoDiente) : null,
                'rima' => $datosCortos ? null : $rima,
                'procedencia' => $datosCortos ? null : $procedencia,
                'ubicacion_inicial' => filled($datosCortos ? $rima : $ubicacion) ? trim((string) ($datosCortos ? $rima : $ubicacion)) : null,
                'notas_iniciales' => $observaciones->implode(' · ') ?: null,
            ];
        }

        return $registros;
    }

    private function normalizar(string $value): string
    {
        return Str::upper(Str::squish(Str::ascii($value)));
    }
}
