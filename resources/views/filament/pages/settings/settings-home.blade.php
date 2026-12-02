@php
    use App\Filament\Pages\EmisorSettings;
    use App\Filament\Pages\Settings\FormatosSettings;
    use App\Filament\Pages\Settings\SatSettings;
    use App\Filament\Pages\Settings\ServiciosSettings;
    use App\Filament\Pages\Settings\UsuariosSettings;
    use App\Filament\Resources\CsdResource;
    use App\Filament\Resources\InvoiceSerieResource;
@endphp

<x-filament-panels::page>
    <div class="mb-6 max-w-3xl">
        <div class="portal-kicker">Configuración central</div>
        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
            Administra los datos fiscales de la empresa, catálogos del SAT, certificados, series y servicios de timbrado
            desde un solo lugar.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-portal.settings-card
            title="Empresa"
            description="Datos fiscales del emisor, régimen, domicilio y logo."
            icon="heroicon-o-building-office-2"
            :href="EmisorSettings::getUrl()"
            badge="Editable"
            meta="RFC, razón social y logo"
        />

        <x-portal.settings-card
            title="Catálogos SAT"
            description="15 catálogos oficiales para construir correctamente cada CFDI."
            icon="heroicon-o-circle-stack"
            :href="SatSettings::getUrl()"
            badge="Solo lectura"
            meta="Productos, unidades, impuestos y más"
        />

        <x-portal.settings-card
            title="Certificados CSD"
            description="Certificados de sello digital y vigencias autorizadas."
            icon="heroicon-o-shield-check"
            :href="CsdResource::getUrl('index')"
            :badge="$activeCsdCount > 0 ? 'Activo' : 'Sin activo'"
            :meta="$csdCount.' certificado(s) registrado(s)'"
        />

        <x-portal.settings-card
            title="Series y folios"
            description="Series autorizadas y consecutivos para la numeración de facturas."
            icon="heroicon-o-hashtag"
            :href="InvoiceSerieResource::getUrl('index')"
            badge="Editable"
            :meta="$serieCount.' serie(s) configurada(s)'"
        />

        <x-portal.settings-card
            title="Formatos de factura"
            description="Presentación y contenido del PDF generado para cada comprobante."
            icon="heroicon-o-document-text"
            :href="FormatosSettings::getUrl()"
            badge="Próximamente"
            meta="Formato CFDI 4.0 estándar"
        />

        <x-portal.settings-card
            title="Servicios y PAC"
            description="Estado del timbrado, credenciales del PAC y envío de correo."
            icon="heroicon-o-wrench-screwdriver"
            :href="ServiciosSettings::getUrl()"
            badge="Solo lectura"
            meta="SendFactura y correo"
        />

        <x-portal.settings-card
            title="Usuarios y accesos"
            description="Consulta los usuarios con acceso al panel de facturación."
            icon="heroicon-o-users"
            :href="UsuariosSettings::getUrl()"
            badge="Solo lectura"
            :meta="$userCount.' usuario(s) registrado(s)'"
        />
    </div>
</x-filament-panels::page>
