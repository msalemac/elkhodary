<?php

namespace Modules\System\Filament\Forms;

use Filament\Forms\Components\Select;
use Modules\System\Support\Icons;

/**
 * اختيار أيقونة (اختياري دايمًا) — نفس الخانة في أي شاشة:
 *   IconPicker::make('icon')
 * بتعرض شكل الأيقونة، والبحث بالعربي (بيت، تليفون، ضمان…) أو بالإنجليزي (car, tag…).
 */
final class IconPicker
{
    public static function make(string $name = 'icon'): Select
    {
        return Select::make($name)
            ->label('الأيقونة')
            ->native(false)
            ->searchable()
            ->allowHtml()
            ->placeholder('من غير أيقونة')
            ->options(fn () => Icons::options(Icons::popular()))
            ->getSearchResultsUsing(fn (string $search): array => Icons::options(Icons::search($search)))
            ->getOptionLabelUsing(fn ($value): ?string => $value ? Icons::optionHtml((string) $value) : null)
            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                if (! Icons::isValid($value)) {
                    $fail('الأيقونة دي مش موجودة.');
                }
            })
            ->helperText('اختياري — دوّر بالعربي (بيت، تليفون، ضمان، عربية…) أو بالإنجليزي (car, tag, gift…). ⭐ أيقوناتي المرفوعة في الأول (المظهر ← أيقوناتي). شكل كل الأيقونات من الإعدادات ← المظهر');
    }
}
