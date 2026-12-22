<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\OfficeReport;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(OfficeReport $report): Response
    {
        return Inertia::render('Panel/Home', [
            'summary' => $report->summary(),
            'latestProperties' => $report->latestProperties(),
            'latestLeads' => $report->latestLeads(),
        ]);
    }
}
