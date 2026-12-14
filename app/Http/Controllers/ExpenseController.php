<?php

namespace App\Http\Controllers;

use App\Expense;
use App\Payment;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = Expense::with('user')->OrderByDesc('date_time')->paginate(20);
        Controller::NumberFormat($expenses);
        $expense = Expense::sum('expense');
        $payments_cost = Payment::proved()->sum('payment_cost');
        $memberFees = Payment::proved()->select('user_id')->selectColumnSum('payment_cost', 'payments_cost')
            ->groupBy('user_id');
        $users = User::leftJoinSub($memberFees, 'fees', 'fees.user_id', '=', 'users.id')
            ->orderBy('users.id')->get([
                'users.id', 'users.acc_id', 'users.f_name', 'users.l_name', 'users.username',
                'users.relation', 'users.new_login', 'fees.payments_cost',
            ]);

        return view('expense', compact('expenses', 'expense', 'payments_cost', 'users'));
    }

    public function create(Request $request)
    {
        $input = $request->all();
        if($input["expense"]!=null){$input["expense"] = str_replace(",","",$input["expense"]);}
        $request->replace((array)$input);

        $user_id = auth()->user()->id;

        $date_time = verta();

        $this->Validate($request, [
            'expense' => 'required|integer',
            'description' => 'nullable|string',
        ]);

        Expense::create([
            'user_id' => $user_id,
            'date_time' => $date_time,
            'expense' => $request['expense'],
            'description' => $request['description'],
        ]);

        return back();
    }

    public function delete($id)
    {
        $expense = Expense::query()->findOrFail($id);
        $expense -> delete();
        return redirect()->back();
    }
}
