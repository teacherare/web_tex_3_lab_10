<?php

namespace App\Http\Controllers;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Publication;
use App\Models\Teaching;
use App\Models\Student;
use App\Models\Other;
use App\Models\Message;
use App\Models\WebsiteEvaluation;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'educationCount' => Education::count(),
            'experienceCount' => Experience::count(),
            'publicationCount' => Publication::count(),
            'teachingCount' => Teaching::count(),
            'studentCount' => Student::count(),
            'otherCount' => Other::count(),
            'messageCount' => Message::count(),
            'evaluationCount' => WebsiteEvaluation::count(),
        ]);
    }
}