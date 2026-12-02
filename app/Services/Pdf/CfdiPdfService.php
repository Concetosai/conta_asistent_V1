<?php

declare(strict_types=1);

namespace App\Services\Pdf;

use CfdiUtils\Nodes\XmlNodeUtils;
use PhpCfdi\CfdiCleaner\Cleaner;
use PhpCfdi\CfdiToPdf\Builders\Html2PdfBuilder;
use PhpCfdi\CfdiToPdf\CfdiDataBuilder;
use PhpCfdi\CfdiToPdf\Converter;

final class CfdiPdfService
{
    /**
     * Genera el contenido binario de un PDF a partir del XML timbrado.
     */
    public function generate(string $xmlStamped): string
    {
        // 1. Limpiar el XML
        $xml = Cleaner::staticClean($xmlStamped);

        // 2. Crear la estructura de nodos
        $comprobante = XmlNodeUtils::nodeFromXmlString($xml);

        // 3. Construir el objeto de datos del CFDI
        $cfdiData = (new CfdiDataBuilder())->build($comprobante);

        // 4. Crear el conversor
        $converter = new Converter(new Html2PdfBuilder());

        // 5. Generar el PDF. La librería devuelve un objeto que se convierte a string
        // pero ese string es la RUTA al archivo temporal.
        $pdfPath = (string) $converter->createPdf($cfdiData);

        // 6. Leer el contenido real del archivo
        if (file_exists($pdfPath)) {
            $pdfContent = file_get_contents($pdfPath);
            @unlink($pdfPath); // Borrar el temporal para no llenar el disco
            return $pdfContent;
        }

        throw new \RuntimeException("No se pudo generar el PDF en la ruta: " . $pdfPath);
    }
}
