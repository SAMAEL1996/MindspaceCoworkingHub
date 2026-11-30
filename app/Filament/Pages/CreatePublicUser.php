<?php

namespace App\Filament\Pages;

use Filament\Pages\SimplePage;
use Filament\Support\Enums\MaxWidth;

class CreatePublicUser extends SimplePage
{
    protected static string $view = 'create-public-user';

    protected static ?string $title = 'Create an account';

    protected function getLayoutData(): array
    {
        return [
            'hasTopbar' => false,
            'maxWidth' => MaxWidth::ExtraLarge,
        ];
    }
}
