<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First and last names can each occupy 255 characters, plus the separating space.
        $this->resizeNames(511);
    }

    public function down(): void
    {
        $this->resizeNames(255);
    }

    private function resizeNames(int $length): void
    {
        foreach (['payments', 'loans', 'requests'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($length) {
                $table->string('proved_by', $length)->nullable()->change();
                $table->string('creator', $length)->nullable()->change();
            });
        }
    }
};
