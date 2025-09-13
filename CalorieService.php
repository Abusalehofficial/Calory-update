<?php
declare(strict_types=1);

final class CalorieService {
    public static function bmr(float $w,float $h,int $age,string $gender): float {
        $age=max(14,min(90,$age));
        if (strtolower($gender)==='female'){ return 10*$w + 6.25*$h - 5*$age - 161; }
        return 10*$w + 6.25*$h - 5*$age + 5;
    }

    public static function tdee(float $bmr,float $activity=1.375): float {
        return $bmr*$activity;
    }

    public static function targetFromGoal(float $tdee,string $goal): float {
        $g=strtolower($goal);
        if ($g==='fat loss')  return max(1000,$tdee-500);
        if ($g==='weight gain') return $tdee+300;
        return $tdee;
    }

    /**
     * Recommended protein (g/day) — dynamic by goal
     * fat loss: 1.8–2.2 g/kg -> pick 2.0
     * maintenance: 1.6 g/kg
     * gain: 1.8 g/kg
     */
    public static function recommendedProtein(float $weightKg, string $goal): float {
        $g = strtolower(trim($goal));
        if ($g === 'fat loss')     return round($weightKg * 2.0, 1);
        if ($g === 'weight gain')  return round($weightKg * 1.8, 1);
        return round($weightKg * 1.6, 1); // maintenance
    }

    /**
     * Sugar budget (g/day) based on % of target calories.
     * WHO upper guideline ~10% kcal from free sugar (conservative).
     * grams = (percent * targetCalories) / 4
     */
    public static function sugarBudget(float $targetCalories, float $percent = 0.10): float {
        $percent = max(0.03, min(0.12, $percent)); // clamp 3–12%
        return round(($percent * $targetCalories) / 4.0, 1);
    }
}
