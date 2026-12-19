<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'designer_id')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->foreignId('designer_id')->nullable()->constrained()->restrictOnDelete();
            });
        }

        // The original credits remain available to the admin when choosing an owner.
        DB::table('projects')->whereNull('designer_id')->update([
            'designer_id' => DB::table('designer_project')
                ->selectRaw('MIN(designer_id)')
                ->whereColumn('project_id', 'projects.id')
                ->havingRaw('COUNT(*) = 1'),
        ]);
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('projects')->whereNotNull('designer_id')->orderBy('id')->chunkById(200, function ($projects) {
                foreach ($projects as $project) {
                    DB::table('designer_project')->where('project_id', $project->id)->delete();
                    DB::table('designer_project')->insert([
                        'project_id' => $project->id,
                        'designer_id' => $project->designer_id,
                    ]);
                }
            });
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('designer_id');
        });
    }
};
