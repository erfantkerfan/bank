<?php

namespace App;

use App\Concerns\SelectsColumnSums;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;


class Payment extends Model
{
    use SoftDeletes;
    use SelectsColumnSums;

    public const PAYMENT_TO_SCORE_DIVISOR = 10000000; // 1 Millions Tomans equal 1 point

    protected $guarded = ['id'];
    protected $casts = ['deleted_at'];

    protected $fillable = [
        'user_id','payment','payment_cost','loan_payment','loan_payment_force','description','date_time','is_proved',
        'proved_by','creator','delay','note'
    ];


    public function user()
    {
        return $this->belongsTo(user::class);
    }

    public static function all_payment_summary()
    {
        $totals = self::select('is_proved')->withTotals(['payment', 'payment_cost', 'loan_payment', 'loan_payment_force'])
            ->groupBy('is_proved')->toBase()->get()->keyBy('is_proved');
        $approved = $totals->get(1);
        $pending = $totals->get(0);

        return (object) [
            'payments_p' => $approved->payment ?? 0,
            'payments_np' => $pending->payment ?? 0,
            'payments_cost_np' => $pending->payment_cost ?? 0,
            'loan_payments_p' => $approved->loan_payment ?? 0,
            'loan_payments_np' => $pending->loan_payment ?? 0,
            'loan_payments_force_p' => $approved->loan_payment_force ?? 0,
            'loan_payments_force_np' => $pending->loan_payment_force ?? 0,
        ];
    }

    public function onlinepayment()
    {
        return $this->hasMany(Onlinepayment::class);
    }

    // scopes
    public function scopeProved(Builder $builder): Builder
    {
        return $builder->where('is_proved', '=', '1');
    }

    public function scopeWithTotals(Builder $query, array $columns): Builder
    {
        foreach ($columns as $column) {
            $query->selectColumnSum($column);
        }

        return $query;
    }

    public function scopeApprovedTotals(Builder $query): Builder
    {
        return $query->proved()->withTotals(['payment', 'payment_cost', 'delay', 'loan_payment', 'loan_payment_force']);
    }
}
