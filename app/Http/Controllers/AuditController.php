<?php

namespace App\Http\Controllers;

use App\Http\Requests\TableRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Tables\AuditPresenter;
use App\Services\Tables\AuditTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function __construct(private readonly AuditTable $table) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('audit.index', [
            'users' => User::whereIn('id', $this->table->query($request->user())->select('user_id')->distinct())->orderBy('name')->pluck('name')->unique(),
            'actions' => collect(AuditPresenter::ACTIONS)->sort()->values(),
            'entities' => collect(AuditPresenter::ENTITIES)->push('Planning')->sort()->values(),
        ]);
    }

    public function data(TableRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', AuditLog::class);

        return response()->json($this->table->data($request));
    }
}
