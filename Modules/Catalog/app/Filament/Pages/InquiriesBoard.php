<?php

namespace Modules\Catalog\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Filament\Resources\Inquiries\InquiryResource;
use Modules\Catalog\Models\Inquiry;
use Modules\System\Support\Nav;

/**
 * 🗂 لوحة الاستفسارات — كانبان (CLOSE-2 · 01 §15 · 02 §15):
 * جديد ← اتكلّمنا ← اتسعّر ← اتباع / ضاع — اسحب الكارت لعمود تاني، و"ضاع" بيسأل عن السبب.
 * المقفول (اتباع/ضاع) بيظهر آخر 30 يوم بس.
 */
class InquiriesBoard extends Page
{
    use HasPageShield;

    protected string $view = 'catalog::pages.inquiries-board';

    /** فلتر: كل الموظفين أو استفساراتي */
    public string $who = 'all';

    public static function getNavigationLabel(): string
    {
        return 'لوحة الاستفسارات';
    }

    public static function getNavigationGroup(): ?string
    {
        return Nav::group('customers');
    }

    public static function getNavigationIcon(): ?string
    {
        return Nav::icon('kanban');
    }

    public static function getNavigationSort(): ?int
    {
        return 0;
    }

    public function getTitle(): string
    {
        return 'لوحة الاستفسارات';
    }

    public function getSubheading(): ?string
    {
        return 'اسحب الكارت من عمود لعمود. "ضاع" بيسأل عن السبب · المقفول بيظهر آخر 30 يوم.';
    }

    public function columns(): array
    {
        $q = Inquiry::query()->with(['item', 'handler'])
            ->when($this->who === 'me', fn ($query) => $query->where('handled_by', auth()->id()))
            ->where(fn ($w) => $w->whereIn('status', ['new', 'contacted', 'priced'])->orWhere('closed_at', '>=', now()->subDays(30)))
            ->latest()->limit(400)->get()->groupBy('status');

        return collect(Inquiry::STATUSES)->map(fn ($label, $key) => [
            'key' => $key, 'label' => $label, 'color' => Inquiry::STATUS_COLORS[$key] ?? 'gray', 'cards' => $q->get($key, collect()),
        ])->values()->all();
    }

    /** أرقام آخر 30 يوم: العدد · نسبة التحويل · ضغطات واتساب */
    public function stats(): array
    {
        return rescue(function () {
            $since = now()->subDays(30);
            $total = Inquiry::where('created_at', '>=', $since)->count();
            $won = Inquiry::where('status', 'won')->where('closed_at', '>=', $since)->count();
            $lost = Inquiry::where('status', 'lost')->where('closed_at', '>=', $since)->count();
            $reasons = Inquiry::where('status', 'lost')->where('closed_at', '>=', $since)->whereNotNull('lost_reason')
                ->groupBy('lost_reason')->selectRaw('lost_reason, COUNT(*) as n')->orderByDesc('n')->limit(3)->pluck('n', 'lost_reason')->all();
            $wa = DB::table('wa_clicks')->where('created_at', '>=', $since);
            $pages = (clone $wa)->groupBy('page')->selectRaw('page, COUNT(*) as n')->orderByDesc('n')->pluck('n', 'page')->all();

            return ['total' => $total, 'won' => $won, 'lost' => $lost, 'rate' => $won + $lost ? round($won * 100 / ($won + $lost)) : null,
                'reasons' => $reasons, 'wa' => (clone $wa)->count(), 'wa_pages' => $pages];
        }, ['total' => 0, 'won' => 0, 'lost' => 0, 'rate' => null, 'reasons' => [], 'wa' => 0, 'wa_pages' => []], false);
    }

    /** السحب لعمود ← من الـ JS */
    public function move(int $id, string $status): void
    {
        $r = Inquiry::find($id);
        if (! $r || ! isset(Inquiry::STATUSES[$status]) || $r->status === $status || ! InquiryResource::canEdit($r)) {
            return;
        }
        if ($status === 'lost') {
            $this->mountAction('lose', ['id' => $id]);

            return;
        }
        $r->moveTo($status);
        Notification::make()->success()->title(Inquiry::STATUSES[$status] . ' ✓')->body($r->name)->duration(2500)->send();
    }

    public function loseAction(): Action
    {
        return Action::make('lose')
            ->modalHeading('ضاع ليه؟')
            ->modalWidth('md')
            ->schema([
                Select::make('reason')->label('السبب')->options(array_diff_key(Inquiry::LOST_REASONS, ['old' => 1]))->required()->native(false),
                TextInput::make('note')->label('ملاحظة (اختياري)')->maxLength(300),
            ])
            ->action(function (array $data, array $arguments) {
                $r = Inquiry::find($arguments['id'] ?? 0);
                if ($r && InquiryResource::canEdit($r)) {
                    $r->moveTo('lost', $data['reason'], $data['note'] ?? null);
                }
            });
    }

    public static function waUrl(Inquiry $r): string
    {
        return $r->whatsappUrl();
    }
}
