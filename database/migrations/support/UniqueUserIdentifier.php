<?php

namespace Database\Migrations\Support;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class UniqueUserIdentifier extends Migration
{
    public function __construct(private readonly string $column)
    {
    }

    public function shouldRun(): bool
    {
        return !Schema::hasIndex('users', [$this->column], 'unique');
    }

    public function up(): void
    {
        $duplicate = DB::table('users')
            ->selectRaw('MIN(id) AS first_id, MAX(id) AS last_id')
            ->groupBy($this->column)->havingRaw('COUNT(*) > 1')->first();

        if ($duplicate) {
            throw new RuntimeException(
                "Duplicate users.{$this->column} on user IDs {$duplicate->first_id} and {$duplicate->last_id}. ".
                'Resolve duplicate values, including soft-deleted accounts, then rerun the migration.'
            );
        }

        Schema::table('users', fn (Blueprint $table) => $table->unique($this->column));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropUnique([$this->column]));
    }
}
