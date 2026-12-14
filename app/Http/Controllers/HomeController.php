<?php

namespace App\Http\Controllers;
use Hekmatinasser\Verta\Verta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HomeController extends Controller
{
    public function username()
    {
        return 'username';
    }

    public function index()
    {
        $user = auth()->user();
        $summary = $user->summary();
        $payments = $user->paymentHistoryPage($summary->payments);
        Controller::NumberFormat($payments);

        $loans = $user->Loan()->paginate(12, ['*'], 'loans');
        Controller::NumberFormat($loans);

        $loans_archive = $user->Loan()->onlyTrashed()->paginate(12, ['*'], 'loans_archive');
        Controller::NumberFormat($loans_archive);

        $requests = $user->request()->get();
        Controller::NumberFormat($requests);
        
        $permission = 0;
        
        return view('home', compact('payments', 'loans', 'summary', 'user', 'permission', 'requests', 'loans_archive'));
    }
}
