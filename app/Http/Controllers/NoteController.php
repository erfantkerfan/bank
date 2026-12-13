<?php

namespace App\Http\Controllers;

use Hekmatinasser\Verta\Verta;
use App\User;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index()
    {
        $users = User::where('note', '!=', null)->orWhere('user_note', '!=', null)
            ->orderBy('user_note_date','desc')
            ->orderBy('note_date', 'desc')->paginate(20);

        return view('notes', compact('users'));
    }

    public function user_note(Request $request)
    {
        $data = $request->validate([
            'user_note' => 'present|nullable|string',
            'user_id' => 'sometimes|required|integer|min:1',
        ]);

        $user = $request->user();
        if (isset($data['user_id']) && (int) $data['user_id'] !== (int) $user->id) {
            abort_unless($user->is_super_admin == 1, 403);
            $user = User::query()->findOrFail($data['user_id']);
        }

        $user->user_note = $data['user_note'];
        $user->user_note_date = Verta::now();
        $user->save();

        return back();
    }

    public function delete($id)
    {
        $user = User::query()->findOrFail($id);
        $user->note = null;
        $user->note_date = null;
        $user->save();

        return back();
    }

    public function delete_user($id)
    {
        $user = User::query()->findOrFail($id);
        $user->user_note = null;
        $user->user_note_date = null;
        $user->save();

        return back();
    }
}
