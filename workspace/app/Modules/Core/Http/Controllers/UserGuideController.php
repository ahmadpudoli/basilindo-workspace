<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserGuideController extends Controller
{
    public function __invoke(Request $request, ?string $module = null, ?string $group = null, ?string $feature = null): View
    {
        $modules = config('user-guide.modules', []);
        $module ??= 'company';
        abort_unless(isset($modules[$module]), 404);

        $moduleData = $modules[$module];
        $group ??= array_key_first($moduleData['groups']);
        abort_unless(isset($moduleData['groups'][$group]), 404);
        $groupData = $moduleData['groups'][$group];
        $feature ??= $groupData['items'][0] ?? null;
        abort_unless($feature !== null && in_array($feature, $groupData['items'], true) && isset($moduleData['items'][$feature]), 404);

        return view('modules.core.user-guide', [
            'modules' => $modules,
            'activeModule' => $module,
            'activeGroup' => $group,
            'activeFeature' => $feature,
            'moduleData' => $moduleData,
            'groupData' => $groupData,
            'page' => $moduleData['items'][$feature],
        ]);
    }
}
