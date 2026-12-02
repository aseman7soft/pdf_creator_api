<?php

declare(strict_types=1);

use App\Models\Template;
use Database\Seeders\TemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tahvil / تعهدنامه sheets. Earlier template migrations already ran in
 * production, so this slug is upserted here (snapshot included) and granted
 * to every API project that can already print flight-ticket. Project 1 is
 * restricted, so without the grant the new slug returns TEMPLATE_NOT_ALLOWED.
 *
 * Additive only. Do not edit the older travel-template migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new TemplateSeeder)->seedTahvilDocuments();

        $flightId = DB::table('templates')->where('slug', 'flight-ticket')->value('id');
        $tahvilId = DB::table('templates')->where('slug', 'tahvil-document')->value('id');

        if ($flightId === null || $tahvilId === null) {
            return;
        }

        $projectIds = DB::table('api_project_template')
            ->where('template_id', $flightId)
            ->distinct()
            ->pluck('api_project_id');

        $now = now();
        $rows = [];

        foreach ($projectIds as $projectId) {
            $rows[] = [
                'api_project_id' => $projectId,
                'template_id' => $tahvilId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('api_project_template')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Template::query()->where('slug', 'tahvil-document')->delete();
    }
};
