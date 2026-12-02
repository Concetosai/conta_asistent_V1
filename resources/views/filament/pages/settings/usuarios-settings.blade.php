<x-filament-panels::page>
    <div class="mb-6 max-w-3xl">
        <div class="portal-kicker">Accesos</div>
        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
            Usuarios con acceso al panel. Actualmente no existen roles ni permisos diferenciados: todos los usuarios
            autenticados pueden consultar y operar el sistema.
        </p>
    </div>

    <x-filament::section heading="Usuarios registrados" description="Consulta de solo lectura.">
        @if ($users->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-white/15">
                <x-filament::icon icon="heroicon-o-users" class="mx-auto h-8 w-8 text-gray-400" />
                <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">No hay usuarios registrados.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="px-3 py-2 font-semibold">Usuario</th>
                            <th class="px-3 py-2 font-semibold">Correo</th>
                            <th class="px-3 py-2 font-semibold">Alta</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">
                                    <span class="flex items-center gap-2">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="rounded-full bg-[#16A6A1]/10 px-2 py-0.5 text-[10px] font-semibold text-[#0F7F7B] dark:bg-[#16A6A1]/15 dark:text-[#5FE0DA]">
                                                Tú
                                            </span>
                                        @endif
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-gray-600 dark:text-gray-300">{{ $user->email }}</td>
                                <td class="px-3 py-3 text-gray-500 dark:text-gray-400">
                                    {{ $user->created_at?->format('d/m/Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-5 rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
            {{ $canManageRoles ? 'La administración de roles está habilitada.' : 'Roles y permisos aún no configurados.' }}
        </div>
    </x-filament::section>
</x-filament-panels::page>
