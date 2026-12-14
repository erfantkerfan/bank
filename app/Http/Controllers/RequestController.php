<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequestController extends Controller
{
    public function index()
    {
        $requests = \App\Request::with('user')->where('is_proved', '=', '0')
            ->OrderBy('date_time')->paginate(10);
        Controller::NumberFormat($requests);
        return view('request', compact('requests'));
    }

    public function confirm($id)
    {
        DB::transaction(function () use ($id) {
            $request = \App\Request::query()->lockForUpdate()->findOrFail($id);
            $request->is_proved = 1;
            $request->proved_by = auth()->user()->l_name;
            $request->save();
        });

        return redirect()->back();
    }

    public function create(Request $request)
    {
        $input = $request->all();
        if ($request->has('fee') && $input["fee"] != null) {
            $input["fee"] = str_replace(",", "", $input["fee"]);
        }
        $request->replace((array)$input);

        $creator = auth()->user()->f_name . ' ' . auth()->user()->l_name;

        $this->Validate($request, [
            'type' => 'integer',
            'fee' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        \App\Request::create([
            'user_id' => $request->attributes->get('financial_account_id'),
            'type' => $request['type'],
            'fee' => $request['fee'],
            'description' => $request['description'],
            'date_time' => verta(),
            'creator' => $creator,
        ]);

        return back();
    }

    public function delete($id)
    {
        DB::transaction(function () use ($id) {
            $request = \App\Request::query()->lockForUpdate()->findOrFail($id);
            $this->authorize('delete', $request);
            $request->delete();
        });

        return redirect()->back();
    }

    public function form($id)
    {
        $request = \App\Request::query()->findOrFail($id);
        Controller::NumberFormat($request);
        return view('request_edit', compact('request'));
    }

    public function edit(Request $request, $id)
    {
        $requestfake = \App\Request::query()->findOrFail($id);

        $input = $request->all();
        if ($request->has('fee') && $input["fee"] != null) {
            $input["fee"] = str_replace(",", "", $input["fee"]);
        }
        $request->replace((array)$input);

        $this->Validate($request, [
            'loan' => 'nullable|integer',
            'description' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        $requestfake->fee = $request->fee;
        $requestfake->description = $request->description;
        $requestfake->note = $request->note;

        $requestfake->save();

        return redirect(route('user', ['id' => $requestfake->user_id]));
    }
}
