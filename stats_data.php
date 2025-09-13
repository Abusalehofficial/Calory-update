<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');
start_session(); if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }
$uid=(int)$_SESSION['uid'];
$mode=$_GET['mode']??'month'; $y=(int)($_GET['year']??date('Y')); $m=(int)($_GET['month']??date('m')); $d=(int)($_GET['day']??date('d'));
$pdo=DB::conn();
if($mode==='day'){
  $date=sprintf('%04d-%02d-%02d',$y,$m,$d);
  $st=$pdo->prepare("SELECT item, grams, calories, protein_g, carbs_g, fats_g FROM food_entries WHERE user_id=? AND entry_date=? ORDER BY id DESC"); $st->execute([$uid,$date]);
  echo json_encode(['mode'=>'day','date'=>$date,'rows'=>$st->fetchAll()]); exit;
}
if($mode==='week'){
  $base=new DateTimeImmutable(sprintf('%04d-%02d-%02d',$y,$m,$d));
  $from=$base->modify('monday this week')->format('Y-m-d'); $to=$base->modify('sunday this week')->format('Y-m-d');
  $st=$pdo->prepare("SELECT entry_date, SUM(calories) c, SUM(protein_g) p, SUM(carbs_g) cb, SUM(fats_g) f FROM food_entries WHERE user_id=? AND entry_date BETWEEN ? AND ? GROUP BY entry_date ORDER BY entry_date ASC");
  $st->execute([$uid,$from,$to]); echo json_encode(['mode'=>'week','from'=>$from,'to'=>$to,'rows'=>$st->fetchAll()]); exit;
}
$from=sprintf('%04d-%02d-01',$y,$m); $to=(new DateTimeImmutable($from))->modify('last day of this month')->format('Y-m-d');
$st=$pdo->prepare("SELECT entry_date, SUM(calories) c, SUM(protein_g) p, SUM(carbs_g) cb, SUM(fats_g) f FROM food_entries WHERE user_id=? AND entry_date BETWEEN ? AND ? GROUP BY entry_date ORDER BY entry_date ASC");
$st->execute([$uid,$from,$to]); echo json_encode(['mode'=>'month','from'=>$from,'to'=>$to,'rows'=>$st->fetchAll()]);
