<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Innovators\InnovatorResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\RedirectResponse;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function mountCanAuthorizeResourceAccess(): void
    {
        if (data_get(request()->query(), 'filters.innovator_membership.value') === 'registered') {
            abort_unless(InnovatorResource::canViewAny(), 403);
            abort(new RedirectResponse(InnovatorResource::getUrl('index')));
        }

        static::authorizeResourceAccess();
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
