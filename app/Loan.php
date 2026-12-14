<?php

namespace App;

use App\Concerns\SelectsColumnSums;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use SoftDeletes;
    use SelectsColumnSums;
    protected $guarded = ['id'];
    protected $casts = ['deleted_at'];
    protected $fillable = [
        'user_id','loan','description','date_time','force','is_proved','proved_by','creator','request_date','note'
    ];


    public function user()
    {
        return $this->belongsTo(user::class);
    }

    public static function all_loan_summary()
    {
        $groups = self::select('force', 'is_proved')->selectColumnSum('loan', 'amount')
            ->groupBy('force', 'is_proved')->toBase()->get();
        $totals = [];
        foreach ($groups as $group) {
            $totals[$group->force][$group->is_proved] = $group->amount;
        }

        return (object) [
            'loans_p' => $totals[0][1] ?? 0,
            'loans_np' => $totals[0][0] ?? 0,
            'loans_force_p' => $totals[1][1] ?? 0,
            'loans_force_np' => $totals[1][0] ?? 0,
        ];
    }

    //scopes
    public function scopeProved(Builder $builder):Builder
    {
        return $builder->where('is_proved','=','1');
    }

    public function scopeNotForce(Builder $builder):Builder
    {
        return $builder->where('force','=','0');
    }

    public function scopeForce(Builder $builder):Builder
    {
        return $builder->where('force','=','1');
    }

}
