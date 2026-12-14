<?php

namespace App\Http\Controllers;

use App\Loan;
use App\Onlinepayment;
use App\Payment;
use App\User;
use Illuminate\Http\Request;
use Hekmatinasser\Verta\Verta;
use RuntimeException;
use SplFileObject;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy($request->sort ?: 'acc_id', $request->sort_order ?: 'asc')->get([
            'id', 'acc_id', 'username', 'f_name', 'l_name', 'active', 'is_admin', 'is_super_admin', 'relation', 'new_login',
        ]);
        $all_payment_summary = Payment::all_payment_summary();
        $all_loan_summary = Loan::all_loan_summary();
        return view('admin_panel', compact('users', 'all_payment_summary', 'all_loan_summary'));
    }

    public function loan_report(Request $request)
    {
        $start_date = Verta::parse($request->start_date ?: '1397-01-01')->format('Y-m-d');
        $end = $request->end_date ? Verta::parse($request->end_date) : Verta::now();
        $end_date = $end->format('Y-m-d');
        $dateRange = [
            ['date_time', '>=', $start_date],
            ['date_time', '<', $end->addDay()->format('Y-m-d')],
        ];
        $loans = Loan::Proved()->NotForce()->where($dateRange);
        $loans_force = Loan::Proved()->Force()->where($dateRange);
        return view('loan_report', compact('start_date','end_date','loans','loans_force'));
    }

    public function transaction(Request $request)
    {
        $users = User::transactionReport($request->input('sort'));
        return view('admin_transaction', compact('users'));
    }

    public function user($id)
    {
        $user = User::query()->findOrFail($id);
        $next_user = User::where('acc_id', '>', $user->acc_id)->orderBy('acc_id')->value('id');
        $previous_user = User::where('acc_id', '<', $user->acc_id)->orderByDesc('acc_id')->value('id');
        $summary = $user->summary();
        $payments = $user->paymentHistoryPage($summary->payments);
        Controller::NumberFormat($payments);

        $loans = $user->Loan()->OrderByDesc('date_time')->paginate(12, ['*'], 'loans');
        Controller::NumberFormat($loans);

        $loans_archive = $user->Loan()->onlyTrashed()->OrderByDesc('date_time')->paginate(12, ['*'], 'loans_archive');
        Controller::NumberFormat($loans_archive);

        $requests = $user->request()->get();
        Controller::NumberFormat($requests);

        $permission = 1;

        return view('home', compact('user', 'payments', 'summary', 'loans', 'permission', 'requests',
            'next_user', 'previous_user', 'loans_archive'));
    }

    public function unproved1()
    {
        $payments = Payment::where('is_proved', '=', '0')->with('user')->get();
        Controller::NumberFormat($payments);
        return view('unproved1', compact('payments'));
    }

    public function unproved2()
    {
        $loans = Loan::where('is_proved', '=', '0')->where('force', '0')->with('user')->get();
        $loans_force = Loan::where('is_proved', '=', '0')->where('force', '1')->with('user')->get();
        Controller::NumberFormat($loans);
        Controller::NumberFormat($loans_force);
        return view('unproved2', compact('loans', 'loans_force'));
    }

    public function unproved3()
    {
        $onlines = Onlinepayment::with('payment.user')
            ->whereHas('payment', function ($query) {
                $query->whereNull('delay');
            })->get();
        #TODO: duplicate code: make it compatible with Controller::NumberFormat()
        $array = ['loan', 'payment', 'loan_payment', 'loan_payment_force', 'payment_cost', 'expense', 'instalment', 'instalment_force', 'sum', 'fee'];
        foreach ($array as $par) {
            foreach ($onlines as $var) {
                if (isset($var->payment->$par)) {
                    $var->payment->$par = number_format($var->payment->$par);
                }
            }
        }
        $onlines = (object)$onlines;

        return view('unproved3', compact('onlines'));
    }

    public function database()
    {
        $name = 'Mysql_Backup_Ghaem.sql';
        $path = storage_path('app/public/'.$name);
        abort_unless(is_file($path) && is_readable($path), 503, 'Database backup unavailable.');

        $backup = new SplFileObject($path, 'rb');
        $size = $backup->fstat()['size'];
        abort_if($size === 0, 503, 'Database backup is empty.');

        return response()->streamDownload(static function () use ($backup) {
            while (!$backup->eof()) {
                $chunk = $backup->fread(64 * 1024);
                if ($chunk === false) {
                    throw new RuntimeException('Could not read the database backup.');
                }
                echo $chunk;
            }
        }, $name, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) $size,
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
