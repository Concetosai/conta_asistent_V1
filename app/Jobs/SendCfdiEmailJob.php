<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Cfdi;
use App\Services\Pdf\CfdiPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCfdiEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Cfdi $cfdi
    ) {}

    public function handle(CfdiPdfService $pdfService): void
    {
        // 1. Verificar que el CFDI esté timbrado y tengamos el correo del receptor
        if (empty($this->cfdi->xml_stamped) || empty($this->cfdi->receptor->email)) {
            return;
        }

        // 2. Generar el PDE en binario
        $pdfContent = $pdfService->generate($this->cfdi->xml_stamped);

        // 3. Obtener datos para el correo
        $receptorEmail = $this->cfdi->receptor->email;
        $uuid = $this->cfdi->uuid;
        $emisorNombre = $this->cfdi->emisor->nombre ?? config('app.name');
        $total = $this->cfdi->total;

        // 4. Enviar el correo con los adjuntos
        Mail::raw("Hola {$this->cfdi->receptor->nombre_fiscal},\n\nAdjunto encontrarás tu factura (CFDI) con UUID: {$uuid} por un total de $ {$total}.\n\nSaludos cordiales,\n{$emisorNombre}", function ($message) use ($receptorEmail, $uuid, $pdfContent) {
            $message->to($receptorEmail)
                ->subject("Tu Factura CFDI - UUID: {$uuid}")
                ->attachData($this->cfdi->xml_stamped, "CFDI_{$uuid}.xml", ['mime' => 'application/xml'])
                ->attachData($pdfContent, "CFDI_{$uuid}.pdf", ['mime' => 'application/pdf']);
        });
    }
}
