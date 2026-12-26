<?php

namespace Modules\Content\Filament\Resources\StaticPages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Content\Filament\Resources\StaticPages\Pages\CreateStaticPage;
use Modules\Content\Filament\Resources\StaticPages\Pages\EditStaticPage;
use Modules\Content\Filament\Resources\StaticPages\Pages\ListStaticPages;
use Modules\Content\Models\Page;
use Modules\System\Support\Nav;

/** الصفحات الثابتة: من نحن، الضمان، الخصوصية… — الرابط: /{slug} */
class StaticPageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'pages';

    public static function getNavigationLabel(): string
    {
        return 'الصفحات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('content');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('file-text');
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'صفحة';
    }

    public static function getPluralModelLabel(): string
    {
        return 'الصفحات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()
                ->columnSpan(2)
                ->schema([
                    TextInput::make('title')->label('العنوان')->required()->maxLength(150)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Page::makeSlug($state));
                            }
                        }),
                    TextInput::make('slug')->label('الرابط')->required()->maxLength(150)->withHelp('content.page.slug')
                        ->prefix(fn () => rtrim(url('/'), '/') . '/')
                        ->dehydrateStateUsing(fn (?string $state) => Page::makeSlug($state))
                        ->unique(ignoreRecord: true)
                        ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                            if (in_array(Page::makeSlug($value), Page::reservedSlugs(), true)) {
                                $fail('الرابط ده محجوز لجزء تاني في الموقع — اختار غيره.');
                            }
                        })
                        ->helperText('عربي أو إنجليزي — المسافات بتبقى شرطة. لو غيّرته بعد النشر، اعمل تحويل من الرابط القديم'),
                    RichEditor::make('content')->label('المحتوى')
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('pages')
                        ->fileAttachmentsVisibility('public')
                        ->columnSpanFull(),
                    // S-2: بلوكات تحت المحتوى (صورة جنب نص · قبل وبعد · فيديو · أسئلة · زرار تواصل …)
                    \Modules\Content\Support\Blocks::builder('blocks')->withHelp('content.blocks'),
                ]),

            Grid::make(1)
                ->columnSpan(1)
                ->schema([
                    Section::make('النشر')->schema([
                        Toggle::make('is_published')->label('منشورة')->default(true),
                    ]),
                    // F-83: صفحة خاصة — الباسورد بيتحفظ مشفّر ومش بيتعرض تاني
                    Section::make('🔒 صفحة خاصة بباسورد')->collapsible()->schema([
                        Toggle::make('is_protected')->label('القفل شغال')->live()->withHelp('content.page.protected'),
                        TextInput::make('password_hash')->label(fn (?Page $record) => filled($record?->password_hash) ? 'باسورد جديد (فاضي = زي ما هو)' : 'الباسورد')
                            ->password()->revealable()->minLength(6)->maxLength(100)->autocomplete('new-password')
                            ->formatStateUsing(fn () => null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => \Illuminate\Support\Facades\Hash::make($state))
                            ->required(fn (Get $get, ?Page $record) => $get('is_protected') && blank($record?->password_hash))
                            ->visible(fn (Get $get) => (bool) $get('is_protected'))->withHelp('content.page.password'),
                        \Filament\Forms\Components\Select::make('unlock_hours')->label('تفضل مفتوحة على الجهاز')->native(false)->selectablePlaceholder(false)
                            ->options([1 => 'ساعة', 8 => '8 ساعات', 24 => 'يوم', 168 => 'أسبوع', 720 => 'شهر'])->default(24)
                            ->visible(fn (Get $get) => (bool) $get('is_protected')),
                        \Filament\Infolists\Components\TextEntry::make('password_changed_view')->label('آخر تغيير للباسورد')
                            ->state(fn (?Page $record) => $record?->password_changed_at?->diffForHumans() ?? '—')
                            ->visible(fn (Get $get, ?Page $record) => $get('is_protected') && filled($record?->password_hash)),
                    ]),
                    Section::make('السيو')
                        ->collapsible()
                        ->schema([
                            TextInput::make('meta_title')->label('عنوان جوجل')->maxLength(70)
                                ->placeholder('لو فاضي ← عنوان الصفحة'),
                            Textarea::make('meta_description')->label('وصف جوجل')->rows(3)->maxLength(300)
                                ->helperText('120–160 حرف'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('العنوان')->searchable()->sortable(),
                TextColumn::make('slug')->label('الرابط')->prefix('/')->searchable()->color('gray')
                    ->copyable()->copyableState(fn (Page $r) => $r->url())->copyMessage('اللينك اتنسخ ✓')->icon('heroicon-o-link'),
                IconColumn::make('is_published')->label('منشورة')->boolean(),
                IconColumn::make('is_protected')->label('خاصة 🔒')->boolean()->trueIcon('heroicon-o-lock-closed')->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')->falseColor('gray')->state(fn (Page $r) => $r->locked()),
                TextColumn::make('updated_at')->label('آخر تعديل')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('view')->label('عرض')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Page $record) => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Page $record) => $record->is_published),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaticPages::route('/'),
            'create' => CreateStaticPage::route('/create'),
            'edit' => EditStaticPage::route('/{record}/edit'),
        ];
    }
}
