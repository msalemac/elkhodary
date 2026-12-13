<?php

namespace Modules\Content\Filament\Pages;

use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Modules\Content\Filament\Resources\HomeLayouts\HomeLayoutResource;
use Modules\Content\Models\HomeLayout;

/** 📱 معاينة الرئيسية بالأجهزة (H-3): كمبيوتر · تابلت · موبايل جنب بعض أو واحد واحد — من غير ما تنشر */
class HomeDevices extends Page
{
    protected string $view = 'filament.home-devices';

    protected static ?string $slug = 'home-devices';

    protected static bool $shouldRegisterNavigation = false;

    #[Url]
    public ?int $layout = null;

    public static function canAccess(): bool
    {
        return HomeLayoutResource::canViewAny();
    }

    public function getTitle(): string
    {
        return 'معاينة بالأجهزة' . (($l = $this->record()) ? ' — ' . $l->name : '');
    }

    public function record(): ?HomeLayout
    {
        return $this->layout ? HomeLayout::find($this->layout) : HomeLayout::published();
    }

    public function src(): string
    {
        $l = $this->record();

        return $l && ! $l->is_published ? route('home', ['preview' => $l->id]) : route('home');
    }

    public function getBreadcrumbs(): array
    {
        return [HomeLayoutResource::getUrl() => 'الرئيسية', '#' => 'معاينة بالأجهزة'];
    }
}
