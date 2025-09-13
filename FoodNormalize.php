<?php
declare(strict_types=1);
final class FoodNormalize {
    public static function heightToCm(string $feet,string $inches): float { return round(((int)$feet)*30.48 + ((int)$inches)*2.54,1); }
}
