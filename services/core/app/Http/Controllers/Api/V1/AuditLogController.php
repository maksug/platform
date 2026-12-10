<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Audit\ListAuditLogsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\IndexAuditLogsRequest;
use App\Http\Resources\AuditLogResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    /**
     * GET /api/v1/audit-logs — журнал действий (только чтение).
     */
    public function index(IndexAuditLogsRequest $request, ListAuditLogsAction $action): AnonymousResourceCollection
    {
        return AuditLogResource::collection($action->handle($request->validated()));
    }
}
