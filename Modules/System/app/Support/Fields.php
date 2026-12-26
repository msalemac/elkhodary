<?php

namespace Modules\System\Support;

/**
 * F-1: صلاحيات الخانات — الحاجات الحساسة جوه الشاشات (مش الشاشات نفسها).
 * المطوّر بيشوف كله. التوزيع على الأدوار من: إدارة الوصول ← صلاحيات الخانات.
 */
final class Fields
{
    /** key => [الصلاحية، الاسم، فين بتأثر، الافتراضي للأدوار] */
    public const LIST = [
        'supplier' => ['perm' => 'field.supplier.view', 'label' => '🔒 التاجر وكود التاجر',
            'where' => 'شاشة الصنف (التاجر وكوده) · البحث بكود التاجر في اللوحة', 'roles' => [Roles::MANAGER, Roles::DATA_ENTRY]],
        'cost' => ['perm' => 'field.cost.view', 'label' => '💰 التكلفة',
            'where' => 'كارت النسخة · تكلفة حركات المخزون · قيمة المخزون · فواتير الشراء · تقارير التكلفة', 'roles' => [Roles::MANAGER]],
        'profit' => ['perm' => 'field.profit.view', 'label' => '📈 الربح والهامش',
            'where' => 'تفاصيل فاتورة البيع · تقرير المبيعات والربح', 'roles' => [Roles::MANAGER]],
        'price_edit' => ['perm' => 'field.price.edit', 'label' => '✏️ تعديل سعر البيع',
            'where' => '"سعر بيع جديد" في كارت النسخة · تغيير السعر في فاتورة البيع (من غيرها السعر بيتاخد من الصنف)', 'roles' => [Roles::MANAGER]],
        'below_min' => ['perm' => 'field.price.below_min', 'label' => '⬇️ البيع بأقل من أقصى خصم',   // F-84
            'where' => 'فاتورة البيع: يكمّل بيعة أقل من الحد المسموح (بتأكيد، وبتتسجّل في سجل العمليات) · من غيرها البيعة بتترفض', 'roles' => [Roles::MANAGER]],
    ];

    public static function can(string $key, $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isDeveloper') && $user->isDeveloper()) {
            return true;
        }

        return isset(self::LIST[$key]) && rescue(fn () => $user->can(self::LIST[$key]['perm']), false, false);
    }

    /** [الصلاحية => [الأدوار]] للـ RolesSeeder */
    public static function defaults(): array
    {
        return collect(self::LIST)->mapWithKeys(fn ($f) => [$f['perm'] => $f['roles']])->all();
    }
}
