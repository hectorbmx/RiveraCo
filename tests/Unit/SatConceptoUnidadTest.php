<?php

namespace Tests\Unit;

use App\Models\SatConcepto;
use PHPUnit\Framework\TestCase;

class SatConceptoUnidadTest extends TestCase
{
    public function test_unidad_opcional_del_concepto(): void
    {
        foreach ([[], ['unidad' => null], ['unidad' => ''], ['unidad' => '  ']] as $concepto) {
            $this->assertSame('Pieza', SatConcepto::unidadParaCfdi($concepto));
        }
        $this->assertSame('Actividad', SatConcepto::unidadParaCfdi(['unidad' => 'Actividad']));
    }
}
