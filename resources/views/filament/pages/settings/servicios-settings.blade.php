<x-filament-panels::page>
    <div class="mb-6 max-w-3xl">
        <div class="portal-kicker">Integraciones</div>
        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
            Estado de los servicios externos usados para timbrar y enviar comprobantes. Las credenciales se administran
            mediante variables de entorno y nunca se muestran en esta pantalla.
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section heading="PAC / Timbrado" description="Proveedor autorizado de certificación.">
            <dl class="space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Proveedor</dt>
                    <dd class="text-sm font-semibold text-gray-950 dark:text-white">{{ $pac['name'] }}</dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Ambiente</dt>
                    <dd>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20' => ! $pac['isProduction'],
                            'bg-[#16A6A1]/10 text-[#0F7F7B] ring-1 ring-[#16A6A1]/20 dark:bg-[#16A6A1]/15 dark:text-[#5FE0DA]' => $pac['isProduction'],
                        ])>
                            {{ $pac['environment'] }}
                        </span>
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Credenciales</dt>
                    <dd>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-[#16A6A1]/10 text-[#0F7F7B] ring-1 ring-[#16A6A1]/20 dark:bg-[#16A6A1]/15 dark:text-[#5FE0DA]' => $pac['hasCredentials'],
                            'bg-red-50 text-red-700 ring-1 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/20' => ! $pac['hasCredentials'],
                        ])>
                            {{ $pac['hasCredentials'] ? 'Configuradas' : 'Pendientes' }}
                        </span>
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Endpoint de timbrado</dt>
                    <dd class="max-w-[16rem] truncate text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ $pac['endpointHost'] ?: 'No configurado' }}
                    </dd>
                </div>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Correo" description="Canal usado para enviar los comprobantes a los clientes.">
            <dl class="space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Transporte</dt>
                    <dd class="text-sm font-semibold text-gray-950 dark:text-white">{{ $mail['mailer'] ?: 'No configurado' }}</dd>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Remitente</dt>
                    <dd class="max-w-[16rem] truncate text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ $mail['fromAddress'] ?: 'No configurado' }}
                    </dd>
                </div>
            </dl>

            <div class="mt-5 rounded-xl bg-gray-50 px-3 py-2 text-xs leading-5 text-gray-500 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10">
                La edición de estas credenciales se realiza fuera del panel para evitar exponer secretos.
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
