<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

final class FoodEntry
{
    /**
     * Returns totals for the user's current local day (Asia/Kolkata timezone).
     * All calculations based on config timezone directly.
     */
    public static function todayTotals(int $uid, ?string $targetDate = null): array
    {
        // Use config timezone directly
        $userTz = new \DateTimeZone('Asia/Kolkata');
        
        if ($targetDate) {
            // For specific date (YYYY-MM-DD format)
            $startLocal = new \DateTime($targetDate . ' 00:00:00', $userTz);
        } else {
            // For today
            $startLocal = new \DateTime('today 00:00:00', $userTz);
        }
        
        $endLocal = (clone $startLocal)->modify('+1 day');

        $sql = "
            SELECT
                COALESCE(SUM(calories),  0) AS cal,
                COALESCE(SUM(protein_g), 0) AS p,
                COALESCE(SUM(carbs_g),   0) AS c,
                COALESCE(SUM(fats_g),    0) AS f,
                COALESCE(SUM(sugar_g),   0) AS s,
                COUNT(*) AS entry_count
            FROM food_entries
            WHERE user_id = ?
              AND created_at >= ? AND created_at < ?
        ";

        $st = DB::conn()->prepare($sql);
        $st->execute([
            $uid,
            $startLocal->format('Y-m-d H:i:s'),
            $endLocal->format('Y-m-d H:i:s'),
        ]);

        $r = $st->fetch(\PDO::FETCH_ASSOC) ?: ['cal'=>0, 'p'=>0, 'c'=>0, 'f'=>0, 's'=>0, 'entry_count'=>0];

        return [
            'calories'     => (float)$r['cal'],
            'protein_g'    => (float)$r['p'],
            'carbs_g'      => (float)$r['c'],
            'fats_g'       => (float)$r['f'],
            'sugar_g'      => (float)$r['s'],
            'entry_count'  => (int)$r['entry_count'],
            'date'         => $startLocal->format('Y-m-d'),
            'timezone'     => 'Asia/Kolkata'
        ];
    }

    /**
     * Get entries for a date range with proper timezone handling
     */
    public static function getEntriesForDateRange(int $uid, string $fromDate, string $toDate): array
    {
        $userTz = new \DateTimeZone('Asia/Kolkata');
        
        // Start of from date in user timezone
        $startLocal = new \DateTime($fromDate . ' 00:00:00', $userTz);
        
        // End of to date in user timezone  
        $endLocal = new \DateTime($toDate . ' 23:59:59', $userTz);

        $sql = "
            SELECT 
                id, item, grams, quantity_text, description,
                calories, protein_g, carbs_g, fats_g, sugar_g,
                created_at AS local_created_at,
                DATE(created_at) AS entry_date,
                TIME(created_at) AS entry_time
            FROM food_entries
            WHERE user_id = ?
              AND created_at >= ? AND created_at <= ?
            ORDER BY created_at DESC
        ";

        $st = DB::conn()->prepare($sql);
        $st->execute([
            $uid,
            $startLocal->format('Y-m-d H:i:s'),
            $endLocal->format('Y-m-d H:i:s')
        ]);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }
}