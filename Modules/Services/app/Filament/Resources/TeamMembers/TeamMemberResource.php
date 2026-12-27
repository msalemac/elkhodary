<?php

namespace Modules\Services\Filament\Resources\TeamMembers;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Services\Filament\Resources\TeamMembers\Pages\ManageTeamMembers;
use Modules\Services\Models\TeamMember;
use Modules\System\Support\Nav;

/** 👷 فريق العمل (S-3) — بيظهر في بلوك "الفريق" */
class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    public static function getNavigationLabel(): string
    {
        return 'فريق العمل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('services');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('users-three');
    }

    public static function getNavigationSort(): ?int
    {
        return 5;
    }

    public static function getModelLabel(): string
    {
        return 'عضو';
    }

    public static function getPluralModelLabel(): string
    {
        return 'فريق العمل';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('الاسم')->required()->maxLength(100),
            TextInput::make('role')->label('الوظيفة')->maxLength(120)->placeholder('فني زوايا'),
            TextInput::make('years')->withHelp('services.team.years')->label('سنين الخبرة')->numeric()->minValue(0)->maxValue(60),
            TextInput::make('sort_order')->label('الترتيب')->numeric()->default(0),
            FileUpload::make('photo')->withHelp('services.team.photo')->label('الصورة')->image()->disk('public')->directory('team')->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(3072)->imageEditor()->imageCropAspectRatio('1:1')->slim(480, 480),   // FIX-91
            Textarea::make('bio')->label('نبذة (سطرين)')->rows(3)->maxLength(400),
            Toggle::make('is_visible')->label('ظاهر في الموقع')->default(true)->withHelp('services.team'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo')->label('')->disk('public')->circular()->imageSize(40),
                TextColumn::make('name')->label('الاسم')->weight('bold')->searchable(),
                TextColumn::make('role')->label('الوظيفة'),
                TextColumn::make('years')->label('خبرة')->suffix(' سنة'),
                IconColumn::make('is_visible')->label('ظاهر')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTeamMembers::route('/')];
    }
}
