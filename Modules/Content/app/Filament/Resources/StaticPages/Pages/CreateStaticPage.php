<?php

namespace Modules\Content\Filament\Resources\StaticPages\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Content\Filament\Resources\StaticPages\StaticPageResource;

class CreateStaticPage extends CreateRecord
{
    protected static string $resource = StaticPageResource::class;
}
