<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

final class User {
  public static function create(array $d): int
{
    $sql = "
        INSERT INTO users
        (full_name, email, password_hash, gender, age, height_cm, weight_kg, goal, daily_target, activity_factor, created_at)
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ";

    $st = DB::conn()->prepare($sql);
    $st->execute([
        $d['full_name'],
        $d['email'],
        $d['password_hash'],
        $d['gender'],
        $d['age'],
        $d['height_cm'],
        $d['weight_kg'],
        $d['goal'],
        $d['daily_target'],
        $d['activity_factor']
    ]);

    return (int) DB::conn()->lastInsertId();
}

    public static function byEmail(string $email): ?array { $st=DB::conn()->prepare("SELECT * FROM users WHERE email=? LIMIT 1"); $st->execute([$email]); $r=$st->fetch(); return $r?:null; }
    public static function byId(int $id): ?array { $st=DB::conn()->prepare("SELECT * FROM users WHERE id=? LIMIT 1"); $st->execute([$id]); $r=$st->fetch(); return $r?:null; }
    public static function updateWeightAndTarget(int $id,float $w,float $t): void { $st=DB::conn()->prepare("UPDATE users SET weight_kg=?, daily_target=?, updated_at=NOW() WHERE id=?"); $st->execute([$w,$t,$id]); }
}
