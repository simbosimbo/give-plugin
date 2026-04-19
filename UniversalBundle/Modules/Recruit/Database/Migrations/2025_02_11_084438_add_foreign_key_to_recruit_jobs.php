<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Before adding the foreign key, set recruiter_id to null where not present in users table
        DB::table('recruit_jobs')
            ->whereNotNull('recruiter_id')
            ->whereNotIn('recruiter_id', function ($query) {
                $query->select('id')->from('users');
            })
            ->update(['recruiter_id' => null]);

        Schema::table('recruit_jobs', function (Blueprint $table) {
            $table->unsignedInteger('recruiter_id')->nullable()->change();

            // Add constraint only if not exists (for idempotency in repeated migrations)
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $fkNames = array_map(function ($fk) {
                return $fk->getName();
            }, $sm->listTableForeignKeys('recruit_jobs'));

            if (!in_array('recruit_jobs_recruiter_id_foreign', $fkNames)) {
                $table->foreign('recruiter_id')
                    ->references('id')
                    ->on('users')
                    ->onUpdate('cascade')
                    ->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recruit_jobs', function (Blueprint $table) {
            $table->dropForeign(['recruiter_id']);
            $table->unsignedInteger('recruiter_id')->nullable(false)->change();
        });
    }
};
