<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Reports\BuildOccupancyReport;
use App\Actions\Reports\BuildSalesReport;
use App\Actions\Reports\Export\ExportOccupancyReport;
use App\Actions\Reports\Export\ExportSalesReport;
use App\Actions\Reports\PaymentJournalQuery;
use App\Actions\Reports\ResolveReportHeader;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReportRequest;
use App\Http\Resources\V1\PaymentJournalResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rapports d'activité : ventes, journal des paiements, remplissage, et leurs exports PDF / Excel.
 */
class ReportController extends Controller
{
    public function sales(ReportRequest $request, BuildSalesReport $buildSalesReport): JsonResponse
    {
        return response()->json(['data' => $buildSalesReport->handle($request->filters())->toArray()]);
    }

    public function salesExport(ReportRequest $request, BuildSalesReport $buildSalesReport, ResolveReportHeader $resolveHeader, ExportSalesReport $export): Response
    {
        $filters = $request->filters();

        return $export->handle(
            $buildSalesReport->handle($filters),
            $resolveHeader->handle('Rapport des ventes', $filters, $this->actor($request)),
            $request->exportFormat(),
        );
    }

    public function payments(ReportRequest $request, PaymentJournalQuery $journal): AnonymousResourceCollection
    {
        return PaymentJournalResource::collection(
            $journal->handle($request->filters())->paginate($request->integer('per_page', 50)),
        );
    }

    public function occupancy(ReportRequest $request, BuildOccupancyReport $buildOccupancyReport): JsonResponse
    {
        return response()->json(['data' => $buildOccupancyReport->handle($request->filters())->toArray()]);
    }

    public function occupancyExport(ReportRequest $request, BuildOccupancyReport $buildOccupancyReport, ResolveReportHeader $resolveHeader, ExportOccupancyReport $export): Response
    {
        $filters = $request->filters();

        return $export->handle(
            $buildOccupancyReport->handle($filters),
            $resolveHeader->handle('Rapport de remplissage', $filters, $this->actor($request)),
            $request->exportFormat(),
        );
    }

    private function actor(ReportRequest $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
