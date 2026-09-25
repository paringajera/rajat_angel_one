<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmSetting;

class CrmSettingController extends Controller
{
    public function index()
    {
        $settings = CrmSetting::all()->keyBy('key');
        return view('content.crm.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        foreach ($request->except('_token') as $key => $value) {
            $setting = CrmSetting::where('key', $key)->first();
            if ($setting) {
                if ($setting->type === 'array') {
                    $items = array_map('trim', explode(',', $value));
                    $setting->update(['value' => json_encode($items)]);
                } else {
                    $setting->update(['value' => $value]);
                }
            }
        }

        return redirect()->back()->with('success', 'CRM settings updated successfully!');
    }
}
