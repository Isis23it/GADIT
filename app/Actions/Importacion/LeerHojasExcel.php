<?php

namespace App\Actions\Importacion;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class LeerHojasExcel
{
    private const HOJAS_REQUERIDAS = ['GADIT', 'GADIT 2', 'CONCENTRADO'];

    /**
     * Abre el Excel y devuelve las tres hojas evaluando fórmulas (IMP-02).
     *
     * @return array{gadit: list<list<mixed>>, gadit2: list<list<mixed>>, concentrado: list<list<mixed>>}
     *
     * @throws RuntimeException si falta alguna hoja requerida
     */
    public function leer(string $ruta): array
    {
        $spreadsheet = IOFactory::load($ruta);
        $presentes = $spreadsheet->getSheetNames();

        foreach (self::HOJAS_REQUERIDAS as $nombre) {
            if (! in_array($nombre, $presentes, true)) {
                throw new RuntimeException("Hoja requerida no encontrada: «{$nombre}»");
            }
        }

        $gadit = $spreadsheet->getSheetByName('GADIT');
        $gadit2 = $spreadsheet->getSheetByName('GADIT 2');
        $concentrado = $spreadsheet->getSheetByName('CONCENTRADO');

        assert($gadit !== null && $gadit2 !== null && $concentrado !== null);

        return [
            'gadit' => $this->leerHoja($gadit),
            'gadit2' => $this->leerHoja($gadit2),
            'concentrado' => $this->leerHoja($concentrado),
        ];
    }

    /** @return list<list<mixed>> */
    private function leerHoja(Worksheet $hoja): array
    {
        // calculateFormulas=true: equivalente a WithCalculatedFormulas en maatwebsite/excel
        return $hoja->toArray(null, true, false, false);
    }
}
