<?php

namespace Modules\Fleet\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Fleet\Models\FleetRequest;
use Modules\Fleet\Settings\FleetSettings;

/** 🚚 /fleet (L-2): صفحة الشركات + فورم طلب عرض — مقفول = 404 */
class FleetController
{
    public function page()
    {
        abort_unless(FleetSettings::on(), 404);

        return view('site.fleet.page', ['s' => app(FleetSettings::class), 'done' => session('fleet_done')]);
    }

    public function store(Request $r)
    {
        abort_unless(FleetSettings::on(), 404);
        if (filled($r->input('website'))) {
            return redirect()->route('fleet.page')->with('fleet_done', true);
        }
        $data = $r->validate([
            'company' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) {
                if (class_exists(\Modules\Catalog\Support\Phone::class) && ! \Modules\Catalog\Support\Phone::valid((string) $v)) {
                    $fail('رقم الموبايل مش مظبوط.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'governorate' => ['nullable', 'string', 'max:40'],
            'fleet_size' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'vehicle_types' => ['nullable', 'string', 'max:200'],
            'needs' => ['nullable', 'array'],
            'needs.*' => ['in:' . implode(',', array_keys(FleetRequest::NEEDS))],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [], ['company' => 'اسم الشركة', 'contact_name' => 'اسم المسؤول', 'phone' => 'الموبايل']);
        if (class_exists(\Modules\Catalog\Support\Phone::class)) {
            $data['phone'] = \Modules\Catalog\Support\Phone::normalize($data['phone']);
        }
        $req = FleetRequest::create($data + ['ip' => $r->ip(), 'status' => 'new']);
        rescue(fn () => \Modules\Catalog\Support\StaffAlerts::send('ViewAny:FleetRequest', '🚚 طلب أسطول: ' . $req->company,
            $req->contact_name . ($req->fleet_size ? ' · ' . $req->fleet_size . ' عربية' : ''),
            \Modules\Fleet\Filament\Resources\FleetRequests\FleetRequestResource::getUrl(), 'warning'), report: false);

        return redirect()->route('fleet.page')->with('fleet_done', true);
    }
}
