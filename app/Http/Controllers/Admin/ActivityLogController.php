<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('view-activity-logs');

        $logs = AdminActivityLog::query()
            ->with('admin:id,name,email,role')
            ->latest('created_at')
            ->paginate(25);

        return view('admin.activity-logs.index', [
            'logs' => $logs,
        ]);
    }
}
