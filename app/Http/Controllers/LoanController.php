<?php

namespace App\Http\Controllers;

use App\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function confirm($id)
    {
        return DB::transaction(function () use ($id) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($id);
            if ($loan->loan < 1) {
                return redirect()->route('edit_loan_form', $loan)->withErrors([
                    'loan' => __('validation.min.numeric', ['attribute' => 'loan', 'min' => 1]),
                ]);
            }

            $loan->is_proved = 1;
            $loan->proved_by = auth()->user()->l_name;
            $loan->save();

            return redirect()->route('user_edit', ['id' => $loan->user_id]);
        });
    }

    public function delete($id)
    {
        DB::transaction(function () use ($id) {
            $loan = Loan::query()->lockForUpdate()->findOrFail($id);
            $user = auth()->user();
            if ($user->is_super_admin != 1 && ($loan->user_id != $user->id || $loan->is_proved != 0)) {
                abort(403);
            }

            $loan->delete();
        });

        return redirect()->back();
    }

    public function forcedelete($id)
    {
        $loan = Loan::onlyTrashed()->FindOrFail($id);
        if (auth()->user()->is_super_admin != 1) {
            abort(403);
        }
        $loan->forceDelete();
        return redirect()->back();
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $account = basename(url()->previousPath('/home'));
        $userId = $account === 'home' ? $user->id : $account;
        abort_if($user->is_super_admin != 1 && $user->id != $userId, 403);

        $data = $this->validateLoan($request, [
            'is_proved' => 'nullable|boolean',
            'request_date' => 'string',
        ]);
        $approved = $user->is_super_admin == 1 && $request->boolean('is_proved');

        Loan::create([
            'user_id' => $userId,
            'date_time' => verta(),
            'is_proved' => $approved,
            'proved_by' => $approved ? $user->l_name : null,
            'loan' => $data['loan'],
            'description' => $data['description'] ?? null,
            'force' => $data['force'] ?? false,
            'request_date' => $data['request_date'] ?? null,
            'creator' => $user->f_name . ' ' . $user->l_name,
        ]);

        return back();
    }

    public function show_edit($id)
    {
        $loan = Loan::query()->findOrFail($id);
        return view('loan_edit', compact('loan'));
    }

    public function edit(Request $request, $id)
    {
        $loan = Loan::query()->findOrFail($id);

        if ($loan->is_proved == 1) {
            $loan->proved_by = auth()->user()->f_name . ' ' . auth()->user()->l_name;
        }

        $data = $this->validateLoan($request, [
            'note' => 'nullable|string',
            'request_date' => 'nullable|string',
        ]);

        $loan->loan = $data['loan'];
        $loan->description = $data['description'] ?? null;
        $loan->note = $data['note'] ?? null;
        $loan->force = $data['force'] ?? $loan->force;
        $loan->request_date = $data['request_date'] ?? null;

        $loan->save();

        return redirect(route('user', ['id' => $loan->user_id]));
    }

    private function validateLoan(Request $request, array $rules): array
    {
        $amount = $request->input('loan');
        if (is_string($amount)) {
            $request->merge(['loan' => str_replace(',', '', $amount)]);
        }

        return $request->validate([
            'loan' => 'bail|required|integer|min:1',
            'description' => 'nullable|string',
            'force' => 'boolean',
            ...$rules,
        ]);
    }
}
