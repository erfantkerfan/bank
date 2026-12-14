<?php

namespace App\Http\Controllers\Auth;

use App\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Hekmatinasser\Verta\Verta;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Foundation\Auth\RegistersUsers;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    public function username()
    {
        return 'username';
    }

    public function register(Request $request)
    {
        $validator = $this->validator($request->all());
        $data = $validator->validate();

        try {
            $user = $this->create($data);
        } catch (UniqueConstraintViolationException $exception) {
            $validator->validate();
            throw $exception;
        }

        return $this->registered($request, $user)
            ?: redirect($this->redirectPath($user));
    }

    /**
     * Where to redirect users after registration.
     *
     * @var string
     * @return string
     */

    public function redirectPath($user)
    {
        if (method_exists($this, 'redirectTo')) {
            return $this->redirectTo($user);
        }

        return property_exists($this, 'redirectTo') ? $this->redirectTo : '/home';
    }

    public function redirectTo($user)
    {
        return '/admin/'.$user->id;
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('AdminAuth');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'acc_id'=> 'required|integer|unique:users',
            'is_admin' => 'required|boolean',
            'is_super_admin' => 'required|boolean',
            'f_name' => 'required|string|max:225',
            'l_name' => 'required|string|max:225',
            'phone_number' => 'required|digits:11',
            'faculty_number' => 'nullable|integer',
            'home_number' => 'nullable|integer',
            'email' => 'nullable|string|email|max:255',
            'relation' => 'nullable|string',
            'note' => 'nullable|string',
            'user_note' => 'nullable|string',
            'instalment' => 'nullable|integer',
            'instalment_force' => 'nullable|integer',
            'period' => 'nullable|string',
            'period_force' => 'nullable|string',
            'loan_row' => 'nullable|string',
            'loan_row_force' => 'nullable|string',
            'Cheque' => 'nullable|string',
            'Cheque_force' => 'nullable|string',
            'start_date' => 'nullable|string',
            'start_date_force' => 'nullable|string',
            'active' => 'nullable|boolean',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\User
     */
    protected function create(array $data)
    {
        [$start, $end] = $this->instalmentDates($data['start_date'] ?? null, $data['period'] ?? null);
        [$startForce, $endForce] = $this->instalmentDates($data['start_date_force'] ?? null, $data['period_force'] ?? null);
        $now = Verta::now();

        return User::create([
            ...Arr::except($data, ['Cheque', 'Cheque_force']),
            'password' => bcrypt($data['password']),
            'cheque' => $data['Cheque'] ?? null,
            'cheque_force' => $data['Cheque_force'] ?? null,
            'start_date' => $start,
            'end_date' => $end,
            'start_date_force' => $startForce,
            'end_date_force' => $endForce,
            'note_date' => $now,
            'user_note_date' => isset($data['user_note']) ? $now : null,
            'old_login' => $now,
            'new_login' => $now,
        ]);
    }

    private function instalmentDates(?string $startDate, ?string $period): array
    {
        if ($startDate === null) {
            return ['', null];
        }

        $date = Verta::parse($startDate);
        $start = $date->format('Y/m/d');
        $end = $period === null ? null : $date->addMonths($period - 1)->format('Y/m/d');

        return [$start, $end];
    }
}
