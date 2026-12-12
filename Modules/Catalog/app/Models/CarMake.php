<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** 🚗 ماركة عربية (STEP 23) */
class CarMake extends Model
{
    protected $fillable = ['name', 'name_ar', 'slug', 'is_popular', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['is_popular' => 'boolean', 'is_visible' => 'boolean'];
    }

    /** الأسماء العربي والمشهورة في مصر (01 §9.8 #6) — بتتعدّل من اللوحة */
    public const EGYPT = [
        'Toyota' => 'تويوتا', 'Hyundai' => 'هيونداي', 'Kia' => 'كيا', 'Nissan' => 'نيسان', 'Chevrolet' => 'شيفروليه',
        'Renault' => 'رينو', 'Peugeot' => 'بيجو', 'Skoda' => 'سكودا', 'Mitsubishi' => 'ميتسوبيشي', 'Chery' => 'شيري',
        'Geely' => 'جيلي', 'BYD' => 'بي واي دي', 'MG' => 'إم جي', 'Fiat' => 'فيات', 'Honda' => 'هوندا', 'Mazda' => 'مازدا',
        'Suzuki' => 'سوزوكي', 'Volkswagen' => 'فولكس فاجن', 'Opel' => 'أوبل', 'Mercedes-Benz' => 'مرسيدس', 'BMW' => 'بي إم دبليو',
        'Ford' => 'فورد', 'Jeep' => 'جيب', 'Citroen' => 'ستروين', 'Seat' => 'سيات', 'Subaru' => 'سوبارو', 'Audi' => 'أودي',
        'Proton' => 'بروتون', 'Dacia' => 'داتشيا', 'Lada' => 'لادا', 'Daewoo' => 'دايو', 'Haval' => 'هافال', 'Jetour' => 'جيتور',
        'Changan' => 'شانجان', 'Chery Tiggo' => 'شيري تيجو', 'Jac' => 'جاك', 'Brilliance' => 'بريليانس', 'Speranza' => 'سبرانزا',
        'Isuzu' => 'إيسوزو', 'Lexus' => 'لكزس', 'Land Rover' => 'لاند روفر', 'Volvo' => 'فولفو', 'Cupra' => 'كوبرا', 'Exeed' => 'إكسيد',
    ];

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }

    public function label(): string
    {
        return $this->name_ar ?: $this->name;
    }

    public static function fromSource(string $name): self
    {
        $name = trim($name);

        return static::firstOrCreate(['name' => $name], [
            'name_ar' => self::EGYPT[$name] ?? null,
            'slug' => Str::slug($name) ?: Str::random(6),
            'is_popular' => isset(self::EGYPT[$name]),
            'is_visible' => true,
        ]);
    }
}
