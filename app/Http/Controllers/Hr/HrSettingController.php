<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Services\Hr\HrSettings;
use Illuminate\Http\Request;

/**
 * صفحة إعدادات الـ HR: تعديل قيم config/hr.php من الواجهة (App\Services\Hr\HrSettings).
 */
class HrSettingController extends Controller
{
    public function edit()
    {
        $fields = HrSettings::fields();
        $groups = [];
        foreach (HrSettings::groups() as $id => $group) {
            $groups[$id] = $group + [
                'fields' => array_filter($fields, fn ($f) => $f['group'] === $id),
            ];
        }

        return view('hr.settings.edit', ['groups' => $groups]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(HrSettings::rules(), [], HrSettings::attributes());

        $changed = HrSettings::save($data['settings'], $request->user()?->id);

        return $this->back($changed, count($changed) ? 'تم حفظ الإعدادات (' . count($changed) . ' قيمة تغيّرت).' : 'ما تغيّرت أي قيمة.');
    }

    public function reset(Request $request)
    {
        $group = $request->input('group');
        abort_if($group !== null && !array_key_exists($group, HrSettings::groups()), 404);

        $changed = HrSettings::reset($group);

        return $this->back($changed, 'تم الرجوع للقيم الافتراضية.');
    }

    private function back(array $changed, string $message)
    {
        return redirect()->route('hr.settings.edit')
            ->with('success', $message)
            ->with('recalculate', HrSettings::needsRecalculation($changed));
    }
}
