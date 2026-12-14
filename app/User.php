<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Hekmatinasser\Verta\Verta;

class User extends Authenticatable
{
    use SoftDeletes;
    use Notifiable;

    protected $guarded = ['id'];
    protected $casts = ['deleted_at'];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'username','password','acc_id','is_admin','is_super_admin','phone_number','faculty_number','home_number',
        'f_name','l_name','email','relation','note','user_note','instalment','instalment_force','period','period_force',
        'loan_row','loan_row_force','cheque','cheque_force','start_date','end_date','start_date_force','end_date_force',
        'new_login','old_login','active','user_note_date','note_date'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    public function fullName(): string
    {
        return $this->f_name.' '.$this->l_name;
    }

    public function Loan()
    {
        return $this->hasMany(Loan::class)->orderBy('date_time','desc');
    }

    public function request()
    {
        return $this->hasMany(Request::class)->orderBy('date_time','desc');
    }

    public function Payment()
    {
        return $this->hasMany(Payment::class)->orderByDesc('date_time')->orderBy('id');
    }

    public function recentPayments()
    {
        return $this->hasMany(Payment::class)->Proved()->where('date_time', '>', new Verta('-30 day'))->orderBy('date_time','desc');
    }

    public function paymentHistoryPage($approvedCapital)
    {
        $payments = $this->Payment()->paginate(12, ['*'], 'payments');
        $balance = $approvedCapital;
        if ($payments->currentPage() > 1 && $payments->isNotEmpty()) {
            $first = $payments->first();
            // With equal timestamps, payments with higher IDs appear later in the list.
            $balance = $this->Payment()->proved()->reorder()
                ->where(function ($query) use ($first) {
                    $query->where('date_time', '<', $first->date_time)
                        ->orWhere(fn ($sameDate) => $sameDate->where('date_time', $first->date_time)
                            ->where('id', '>=', $first->id));
                })->sum('payment');
        }

        foreach ($payments as $payment) {
            $payment->sum = $payment->payment_cost + $payment->loan_payment_force + $payment->loan_payment + $payment->payment;
            $payment->momentary = $balance;
            if ($payment->is_proved) {
                $balance -= $payment->payment;
            }
        }

        return $payments;
    }

    public static function transactionReport(?string $sort = null): Collection
    {
        $paymentTotals = Payment::approvedTotals()->addSelect('user_id')->groupBy('user_id');
        $users = self::leftJoinSub($paymentTotals, 'totals', 'totals.user_id', '=', 'users.id')
            ->orderBy('users.acc_id')
            ->get(['users.id', 'users.acc_id', 'users.f_name', 'users.l_name', 'totals.*']);
        $loansByUser = Loan::proved()->whereIn('user_id', self::select('id'))
            ->orderByDesc('date_time')->orderBy('id')->toBase()
            ->get(['user_id', 'loan', 'force'])->groupBy('user_id');

        $emptyLoans = collect();
        foreach ($users as $user) {
            $summary = $user->summary(collect([$user]), $loansByUser->get($user->id, $emptyLoans));
            $summary->debt_all = $summary->debt + $summary->debt_force;
            $user->summary = $summary;
        }

        return $sort === null ? $users : $users->sortByDesc('summary.'.$sort);
    }

    public function summary(?Collection $provedPayments = null, ?Collection $provedLoans = null)
    {
        $provedPayments ??= $this->Payment()->approvedTotals()->reorder()->toBase()->get();
        $provedLoans ??= $this->Loan()->proved()->orderBy('id')->toBase()->get(['loan', 'force']);
        $notForceProvedLoans = $provedLoans->where('force', 0);
        $forceProvedLoans = $provedLoans->where('force', 1);

        $summary['payments']= $provedPayments->sum('payment');

        $summary['payments_cost']=  $provedPayments->sum('payment_cost');
        $summary['delays'] = $provedPayments->sum('delay');

        $summary['loans_all']= $notForceProvedLoans->sum('loan');

        $summary['loans_force_all']= $forceProvedLoans->sum('loan');

        $summary['loans_all_all'] = $summary['loans_force_all'] + $summary['loans_all'] ;

        $summary['loan']= $notForceProvedLoans->first()?->loan ?? 0;

        $summary['loan_force']= $forceProvedLoans->first()?->loan ?? 0;

        $summary['debt']= $summary['loans_all'] - $provedPayments->sum('loan_payment');

        $summary['debt_force']=$summary['loans_force_all'] - $provedPayments->sum('loan_payment_force');

        if($summary['debt']==0){
            $summary['loan']='تسویه شده';
        }

        if($summary['debt_force']==0){
            $summary['loan_force']='تسویه شده';
        }

        return (object)$summary;
    }

}
