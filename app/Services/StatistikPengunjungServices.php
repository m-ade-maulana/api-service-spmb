<?php

namespace App\Services\AppServices;

use App\Models\WebsiteVisit;
use Illuminate\Support\Facades\DB;

class StatistikPengunjungServices
{
    /**
     * Mencatat satu kunjungan halaman.
     */
    public function catatKunjungan(
        string $visitorId,
        ?string $pagePath = null
    ): void {
        WebsiteVisit::create([
            'visitor_hash' => hash('sha256', $visitorId),
            'page_path' => $pagePath,
            'visit_date' => now()->toDateString(),
        ]);
    }

    /**
     * Mengambil statistik pengunjung website.
     */
    public function getStatistik(): array
    {
        $today = now()->toDateString();

        return [
            'unique_today' => WebsiteVisit::query()
                ->where('visit_date', $today)
                ->distinct()
                ->count('visitor_hash'),

            'page_views_today' => WebsiteVisit::query()
                ->where('visit_date', $today)
                ->count(),

            'unique_total' => WebsiteVisit::query()
                ->distinct()
                ->count('visitor_hash'),

            'page_views_total' => WebsiteVisit::query()
                ->count(),
        ];
    }
}
