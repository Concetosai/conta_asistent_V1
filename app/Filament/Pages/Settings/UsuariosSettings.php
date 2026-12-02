<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Models\User;
use Filament\Pages\Page;
use Override;

final class UsuariosSettings extends Page
{
    #[Override]
    protected string $view = 'filament.pages.settings.usuarios-settings';

    #[Override]
    protected static ?string $slug = 'settings-empresarial/usuarios';

    #[Override]
    protected static ?string $title = 'Usuarios y accesos';

    #[Override]
    protected static ?string $breadcrumb = 'Usuarios y accesos';

    #[Override]
    protected static bool $shouldRegisterNavigation = false;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getViewData(): array
    {
        return [
            'users' => User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'created_at']),
            'canManageRoles' => false,
        ];
    }
}
