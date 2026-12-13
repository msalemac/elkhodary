<?php

namespace Modules\Fleet\Filament\Resources\FleetRequests;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Fleet\Filament\Resources\FleetCompanies\FleetCompanyResource;
use Modules\Fleet\Filament\Resources\FleetRequests\Pages\ManageFleetRequests;
use Modules\Fleet\Models\FleetCompany;
use Modules\Fleet\Models\FleetRequest;
use Modules\Fleet\Settings\FleetSettings;
use Modules\System\Support\Nav;

/** 📨 طلبات عرض الأساطيل (L-2) */
class FleetRequestResource extends Resource
{
    protected static ?string $model = FleetRequest::class;

    protected static ?string $slug = 'fleet-requests';

    public static function shouldRegisterNavigation(): bool
    {
        return FleetSettings::on() && parent::shouldRegisterNavigation();
    }

    public static function getNavigationLabel(): string
    {
        return 'طلبات الأساطيل';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('envelope-simple');
    }

    public static function getNavigationSort(): ?int
    {
        return 70;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = rescue(fn () => FleetRequest::query()->where('status', 'new')->count(), 0, false);

        return $n ? (string) $n : null;
    }

    public static function getModelLabel(): string
    {
        return 'طلب أسطول';
    }

    public static function getPluralModelLabel(): string
    {
        return 'طلبات الأساطيل';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('status')->label('الحالة')->options(FleetRequest::STATUSES)->native(false)->required()->withHelp('fleet.request_status'),
            Textarea::make('staff_notes')->label('ملاحظات داخلية')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('company')->label('الشركة')->weight('bold')->searchable()->description(fn (FleetRequest $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('contact_name')->label('المسؤول')->description(fn (FleetRequest $r) => $r->phone),
                TextColumn::make('fleet_size')->label('عربيات')->placeholder('—'),
                TextColumn::make('needs')->label('محتاجين')->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => FleetRequest::NEEDS[$state] ?? $state),
                TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => FleetRequest::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'danger', 'contacted' => 'warning', 'won' => 'success', 'lost' => 'gray'][$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label('الحالة')->options(FleetRequest::STATUSES)])
            ->recordActions([
                EditAction::make()->label('الحالة')->modalWidth('lg'),
                ActionGroup::make([
                    Action::make('wa')->label('واتساب')->icon('heroicon-o-chat-bubble-left-right')
                        ->url(fn (FleetRequest $r) => class_exists(\Modules\Catalog\Support\Phone::class) ? \Modules\Catalog\Support\Phone::whatsapp($r->phone, 'أهلًا ' . $r->contact_name . '، بخصوص طلب عرض أسعار الأسطول لـ ' . $r->company) : null, true),
                    Action::make('details')->label('التفاصيل')->icon('heroicon-o-document-text')->modalSubmitAction(false)
                        ->modalContent(fn (FleetRequest $r) => new \Illuminate\Support\HtmlString('<div dir="rtl" style="line-height:2">'
                            . '<b>' . e($r->company) . '</b> — ' . e($r->contact_name) . ' · ' . e($r->phone) . ' · ' . e((string) $r->email) . '<br>'
                            . 'المحافظة: ' . e((string) $r->governorate) . ' · العربيات: ' . e((string) $r->fleet_size) . ' · الأنواع: ' . e((string) $r->vehicle_types) . '<br>'
                            . 'محتاجين: ' . e(implode('، ', array_map(fn ($n) => FleetRequest::NEEDS[$n] ?? $n, (array) $r->needs))) . '<br>'
                            . nl2br(e((string) $r->message)) . '</div>')),
                    Action::make('convert')->label('اعمله شركة متعاقدة')->icon('heroicon-o-building-office')->color('success')
                        ->visible(fn (FleetRequest $r) => ! $r->fleet_company_id)->requiresConfirmation()
                        ->action(function (FleetRequest $r) {
                            $c = FleetCompany::create(['name' => $r->company, 'contact_name' => $r->contact_name, 'phone' => $r->phone, 'email' => $r->email,
                                'governorate' => $r->governorate, 'status' => 'active', 'notes' => trim($r->vehicle_types . "\n" . $r->message), 'account_manager' => auth()->id()]);
                            $r->forceFill(['fleet_company_id' => $c->id, 'status' => 'won'])->save();

                            return redirect(FleetCompanyResource::getUrl('edit', ['record' => $c]));
                        }),
                    DeleteAction::make(),
                ])->tooltip('المزيد')->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFleetRequests::route('/')];
    }
}
