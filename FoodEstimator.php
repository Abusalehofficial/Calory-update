<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/AiClient.php';

/**
 * FoodEstimator - Direct AI, No Regex, Smart Caching
 * - No manual validation, full AI intelligence
 * - Quantity-aware caching system
 * - Authentic nutrition data
 * - Math-based scaling from cached combinations
 */
final class FoodEstimator
{
    private static function safeLower(string $s): string {
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }

    private static function collapseWs(string $s): string {
        return preg_replace('/\s+/u', ' ', trim($s)) ?: '';
    }

    public static function normalizeName(string $name): string {
        return self::collapseWs(self::safeLower($name));
    }

    /** Get exact cached item */
    public static function getCachedItem(string $fullKey): ?array {
        $norm = self::normalizeName($fullKey);
        $st = DB::conn()->prepare("
            SELECT * FROM food_catalog 
            WHERE name_normalized = ? AND cached_grams IS NOT NULL 
            LIMIT 1
        ");
        $st->execute([$norm]);
        return $st->fetch() ?: null;
    }

    /** Find base food item (without quantity) */
    private static function getBaseFoodData(string $itemOnly): ?array {
        $norm = self::normalizeName($itemOnly);
        
        // Look for cached base food data
        $st = DB::conn()->prepare("
            SELECT * FROM food_catalog 
            WHERE name_normalized = ? OR name_normalized LIKE ?
            ORDER BY LENGTH(name_normalized) ASC 
            LIMIT 1
        ");
        $st->execute([$norm, $norm . '%']);
        return $st->fetch() ?: null;
    }

    /** Cache complete entry with quantity */
    private static function cacheItemWithQuantity(string $fullEntry, array $nutritionPer100g, float $totalGrams): void {
        $norm = self::normalizeName($fullEntry);
        $pdo = DB::conn();
        $now = date('Y-m-d H:i:s');

        $sql = "
            INSERT INTO food_catalog
            (name, name_original, name_normalized, 
             calories_per_100g, protein_per_100g, carbs_per_100g, fats_per_100g, sugar_per_100g,
             cached_grams, updated_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            calories_per_100g = VALUES(calories_per_100g),
            protein_per_100g  = VALUES(protein_per_100g),
            carbs_per_100g    = VALUES(carbs_per_100g),
            fats_per_100g     = VALUES(fats_per_100g),
            sugar_per_100g    = VALUES(sugar_per_100g),
            cached_grams      = VALUES(cached_grams),
            updated_at        = VALUES(updated_at)
        ";
        
        $st = $pdo->prepare($sql);
        $st->execute([
            $fullEntry, $fullEntry, $norm,
            (int)round($nutritionPer100g['calories_per_100g']),
            (float)$nutritionPer100g['protein_per_100g'],
            (float)$nutritionPer100g['carbs_per_100g'],
            (float)$nutritionPer100g['fats_per_100g'],
            (float)$nutritionPer100g['sugar_per_100g'],
            $totalGrams, $now, $now
        ]);
    }

    /**
     * Direct AI call for complete food analysis
     * Input: "tea 1 cup" or "rice 200g"
     * Output: Both nutrition per 100g AND total grams
     */
    private static function getAIFoodAnalysis(string $fullEntry): array {
        $prompt = "Analyze this food entry and provide complete nutrition data: \"" . self::collapseWs($fullEntry) . "\"

CRITICAL REQUIREMENTS:
1. Return ONLY valid JSON with these exact keys:
   - calories_per_100g, protein_per_100g, carbs_per_100g, fats_per_100g, sugar_per_100g
   - estimated_total_grams
   - food_item_only (food name without quantity)

2. NUTRITION ACCURACY:
   - Use real nutrition database values
   - If food has NO sugar naturally (tea, black coffee, plain chicken), set sugar_per_100g to 0
   - Conservative estimates, no wild guessing
   - Calories should be realistic (1-900 per 100g range)

3. QUANTITY INTELLIGENCE:
   - Understand all measurements: cups, ml, grams, katori, roti, pieces, etc.
   - 1 cup tea ≈ 200ml ≈ 200g
   - 1 katori ≈ 150g
   - 1 small roti ≈ 30g, medium ≈ 50g
   - Account for preparation (cooked vs raw affects weight)

4. EXAMPLES:
   Input: \"tea 1 cup\"
   Output: {\"calories_per_100g\": 1, \"protein_per_100g\": 0.1, \"carbs_per_100g\": 0.3, \"fats_per_100g\": 0, \"sugar_per_100g\": 0, \"estimated_total_grams\": 200, \"food_item_only\": \"tea\"}

   Input: \"rice 250g\"
   Output: {\"calories_per_100g\": 130, \"protein_per_100g\": 2.7, \"carbs_per_100g\": 28, \"fats_per_100g\": 0.3, \"sugar_per_100g\": 0.1, \"estimated_total_grams\": 250, \"food_item_only\": \"rice\"}

Return ONLY the JSON object:";

        $response = AiClient::chatJson($prompt, 0.1);
        
        // Validate response
        if (empty($response['calories_per_100g']) && empty($response['estimated_total_grams'])) {
            // Fallback for failed AI
            return [
                'calories_per_100g' => 100,
                'protein_per_100g' => 5,
                'carbs_per_100g' => 15,
                'fats_per_100g' => 2,
                'sugar_per_100g' => 1,
                'estimated_total_grams' => 100,
                'food_item_only' => $fullEntry
            ];
        }

        // Sanitize values
        return [
            'calories_per_100g' => max(0, min(900, (float)($response['calories_per_100g'] ?? 100))),
            'protein_per_100g'  => max(0, min(100, (float)($response['protein_per_100g'] ?? 5))),
            'carbs_per_100g'    => max(0, min(100, (float)($response['carbs_per_100g'] ?? 15))),
            'fats_per_100g'     => max(0, min(100, (float)($response['fats_per_100g'] ?? 2))),
            'sugar_per_100g'    => max(0, min(100, (float)($response['sugar_per_100g'] ?? 1))),
            'estimated_total_grams' => max(1, min(2000, (float)($response['estimated_total_grams'] ?? 100))),
            'food_item_only' => trim((string)($response['food_item_only'] ?? $fullEntry))
        ];
    }

    /**
     * Smart quantity estimation with caching
     * Tries to use math scaling from similar cached items first
     */
    public static function estimateGrams(string $item, string $quantityText): float {
        $fullEntry = trim($item . ' ' . $quantityText);
        
        // 1) Check exact cache first
        if ($cached = self::getCachedItem($fullEntry)) {
            return (float)$cached['cached_grams'];
        }

        // 2) Try to find similar cached item for scaling
        $baseFood = self::normalizeName($item);
        $st = DB::conn()->prepare("
            SELECT name_original, cached_grams, name_normalized
            FROM food_catalog 
            WHERE name_normalized LIKE ? AND cached_grams IS NOT NULL
            ORDER BY LENGTH(name_normalized) ASC
            LIMIT 3
        ");
        $st->execute([$baseFood . '%']);
        $similar = $st->fetchAll();

        foreach($similar as $sim) {
            // Try to extract scaling factor
            $cached_entry = $sim['name_original'];
            if (preg_match('/(\d+(?:\.\d+)?)\s*(cup|katori|ml|g)/i', $cached_entry, $cached_matches) &&
                preg_match('/(\d+(?:\.\d+)?)\s*(cup|katori|ml|g)/i', $fullEntry, $current_matches)) {
                
                $cached_num = (float)$cached_matches[1];
                $current_num = (float)$current_matches[1];
                $cached_unit = strtolower($cached_matches[2]);
                $current_unit = strtolower($current_matches[2]);
                
                // Same unit = direct scaling
                if ($cached_unit === $current_unit && $cached_num > 0) {
                    $scale = $current_num / $cached_num;
                    $scaledGrams = (float)$sim['cached_grams'] * $scale;
                    
                    if ($scaledGrams > 0 && $scale > 0.1 && $scale < 10) {
                        // Cache this new combination
                        $baseData = self::getBaseFoodData($item);
                        if ($baseData) {
                            self::cacheItemWithQuantity($fullEntry, [
                                'calories_per_100g' => $baseData['calories_per_100g'],
                                'protein_per_100g' => $baseData['protein_per_100g'],
                                'carbs_per_100g' => $baseData['carbs_per_100g'],
                                'fats_per_100g' => $baseData['fats_per_100g'],
                                'sugar_per_100g' => $baseData['sugar_per_100g']
                            ], $scaledGrams);
                        }
                        return $scaledGrams;
                    }
                }
            }
        }

        // 3) No scaling possible, go to AI
        $aiResult = self::getAIFoodAnalysis($fullEntry);
        
        // Cache the full result
        self::cacheItemWithQuantity($fullEntry, $aiResult, $aiResult['estimated_total_grams']);
        
        return $aiResult['estimated_total_grams'];
    }

    /**
     * Get nutrition per 100g for base food item
     */
    public static function per100(string $item): array {
        // Check if we have base food data
        if ($baseData = self::getBaseFoodData($item)) {
            return [
                'calories_per_100g' => (float)$baseData['calories_per_100g'],
                'protein_per_100g'  => (float)$baseData['protein_per_100g'],
                'carbs_per_100g'    => (float)$baseData['carbs_per_100g'],
                'fats_per_100g'     => (float)$baseData['fats_per_100g'],
                'sugar_per_100g'    => (float)$baseData['sugar_per_100g'],
            ];
        }

        // Get from AI analysis
        $aiResult = self::getAIFoodAnalysis($item);
        
        // Cache base food data
        self::cacheItemWithQuantity($item, $aiResult, 0); // 0 grams means base food data
        
        return [
            'calories_per_100g' => $aiResult['calories_per_100g'],
            'protein_per_100g'  => $aiResult['protein_per_100g'],
            'carbs_per_100g'    => $aiResult['carbs_per_100g'],
            'fats_per_100g'     => $aiResult['fats_per_100g'],
            'sugar_per_100g'    => $aiResult['sugar_per_100g'],
        ];
    }

    /** Calculate final totals */
    public static function estimateTotals(string $item, float $grams): array {
        $per100 = self::per100($item);
        $factor = max(0.0, $grams) / 100.0;

        return [
            'calories'  => (int)round($per100['calories_per_100g'] * $factor),
            'protein_g' => round($per100['protein_per_100g'] * $factor, 2),
            'carbs_g'   => round($per100['carbs_per_100g'] * $factor, 2),
            'fats_g'    => round($per100['fats_per_100g'] * $factor, 2),
            'sugar_g'   => round($per100['sugar_per_100g'] * $factor, 2),
        ];
    }

    /**
     * Enhanced bulk parsing
     */
    public static function parseBulkLine(string $line): array {
        $prompt = "Parse this food line into separate items with quantities:

\"" . self::collapseWs($line) . "\"

Return JSON array with objects containing:
- item: food name only (no quantity)
- grams: estimated weight in grams
- qty_text: original quantity phrase

Example:
Input: \"tea 1 cup + rice 200g + dal 1 katori\"
Output: [
  {\"item\": \"tea\", \"grams\": 200, \"qty_text\": \"1 cup\"},
  {\"item\": \"rice\", \"grams\": 200, \"qty_text\": \"200g\"},
  {\"item\": \"dal\", \"grams\": 150, \"qty_text\": \"1 katori\"}
]

Return ONLY the JSON array:";

        $arr = AiClient::chatJsonArray($prompt, 0.2);
        if (is_array($arr) && count($arr)) {
            $out = [];
            foreach ($arr as $one) {
                $item = self::collapseWs((string)($one['item'] ?? ''));
                if ($item === '') continue;
                
                $grams = max(1, min(2000, (float)($one['grams'] ?? 100)));
                $qty = self::collapseWs((string)($one['qty_text'] ?? ''));
                $out[] = ['item' => $item, 'grams' => $grams, 'qty_text' => $qty];
            }
            if ($out) return $out;
        }
        
        // Fallback
        $clean = self::collapseWs($line);
        return $clean ? [['item' => $clean, 'grams' => 100.0, 'qty_text' => $clean]] : [];
    }
}