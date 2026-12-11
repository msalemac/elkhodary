<?php

namespace Modules\System\Http\Controllers;

use Illuminate\Http\Request;
use Modules\System\Support\Training;

class TrainingController
{
    public function toggle(Request $request)
    {
        $on = Training::toggle();
        activity('system')->causedBy($request->user())->log($on ? 'تشغيل وضع التدريب' : 'إيقاف وضع التدريب');

        return back();
    }
}
