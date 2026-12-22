<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\OfficeReport;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(OfficeReport $report): Response
    {
        return Inertia::render('Panel/Reports/Index', [
            'groups' => $report->groups(),
            'upcomingVisits' => $report->upcomingVisits(),
        ]);
    }
}
