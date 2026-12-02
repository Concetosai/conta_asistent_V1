<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SendFactura\StampCfdiService;
use Illuminate\Console\Command;
use Throwable;

final class SendFacturaSmokeTest extends Command
{
    protected $signature = "sendfactura:smoke
                            {--receptor=MASO451221PM4 : RFC receptor}
                            {--total=116.00 : Total del CFDI de prueba}";

    protected $description = "Timbrado de prueba contra SendFactura (demo)";

    public function handle(StampCfdiService $stampService): int
    {
        $this->info("Construyendo CFDI 4.0 de prueba...");

        $receptor = (string) $this->option("receptor");
        $total    = (float) $this->option("total");

        $cfdi = $this->buildTestCfdi($receptor, $total);

        try {
            $response = $stampService->stamp(
                cfdiXml: $cfdi,
                rfcEmisor: "MISC491214B86",
                tipoCfdi: "I",
            );

            $this->table(
                ["Campo", "Valor"],
                [
                    ["success", $response->success ? "true" : "false"],
                    ["uuid",    $response->uuid ?? "-"],
                    ["code",    $response->code ?? "-"],
                    ["message", $response->message ?? "-"],
                    ["xml",     $response->stampedXml ? "guardado" : "sin xml"],
                ]
            );

            $this->info("Timbrado OK. XML en storage/app/sendfactura/responses/");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error("ERROR: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function buildTestCfdi(string $receptorRfc, float $total): string
    {
        $subtotal = number_format($total / 1.16, 2, ".", "");
        $iva      = number_format($total - (float) $subtotal, 2, ".", "");

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4"
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xsi:schemaLocation="http://www.sat.gob.mx/cfd/4 http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd"
    Version="4.0" Serie="TEST" Folio="1" Fecha="2026-11-28T12:00:00"
    FormaPago="01" MetodoPago="PUE" Moneda="MXN"
    SubTotal="{$subtotal}" Total="{$total}" TipoDeComprobante="I"
    Exportacion="01" LugarExpedicion="80290">
  <cfdi:Emisor Rfc="MISC491214B86" Nombre="CECILIA MIRANDA SANCHEZ" RegimenFiscal="612"/>
  <cfdi:Receptor Rfc="{$receptorRfc}" Nombre="MARIA OLIVIA MARTINEZ SAGAZ" DomicilioFiscalReceptor="80290" RegimenFiscalReceptor="605" UsoCFDI="G03"/>
  <cfdi:Conceptos>
    <cfdi:Concepto ClaveProdServ="84111506" Cantidad="1" ClaveUnidad="ACT" Descripcion="Servicio de prueba" ValorUnitario="{$subtotal}" Importe="{$subtotal}" ObjetoImp="02">
      <cfdi:Impuestos>
        <cfdi:Traslados>
          <cfdi:Traslado Base="{$subtotal}" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="{$iva}"/>
        </cfdi:Traslados>
      </cfdi:Impuestos>
    </cfdi:Concepto>
  </cfdi:Conceptos>
  <cfdi:Impuestos TotalImpuestosTrasladados="{$iva}">
    <cfdi:Traslados>
      <cfdi:Traslado Base="{$subtotal}" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="{$iva}"/>
    </cfdi:Traslados>
  </cfdi:Impuestos>
</cfdi:Comprobante>
XML;
    }
}
