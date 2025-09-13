<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$uid=(int)$_SESSION['uid'];
$page=max(1,(int)($_GET['page']??1));
$per=min(100,max(5,(int)($_GET['per_page']??20)));
$date_from=$_GET['from']??'';
$date_to=$_GET['to']??'';
$q=trim((string)($_GET['q']??''));

// Build WHERE clause with timezone-aware date filtering
$where="user_id = ?";
$params=[$uid];

if($date_from && $date_to){ 
    // Direct date comparison since data stored in Asia/Kolkata
    $userTz = new DateTimeZone('Asia/Kolkata');
    $startLocal = new DateTime($date_from . ' 00:00:00', $userTz);
    $endLocal = new DateTime($date_to . ' 23:59:59', $userTz);
    
    $where.=" AND created_at BETWEEN ? AND ?"; 
    $params[] = $startLocal->format('Y-m-d H:i:s');
    $params[] = $endLocal->format('Y-m-d H:i:s');
}
elseif($date_from){ 
    $userTz = new DateTimeZone('Asia/Kolkata');
    $startLocal = new DateTime($date_from . ' 00:00:00', $userTz);
    $where.=" AND created_at >= ?"; 
    $params[] = $startLocal->format('Y-m-d H:i:s');
}
elseif($date_to){ 
    $userTz = new DateTimeZone('Asia/Kolkata');
    $endLocal = new DateTime($date_to . ' 23:59:59', $userTz);
    $where.=" AND created_at <= ?"; 
    $params[] = $endLocal->format('Y-m-d H:i:s');
}

if($q!==''){ $where.=" AND item LIKE ?"; $params[]="%$q%"; }

$offset=($page-1)*$per;

// Direct query since data already in Asia/Kolkata timezone
$sql="SELECT SQL_CALC_FOUND_ROWS 
             id, item, grams, calories, protein_g, carbs_g, fats_g, sugar_g,
             DATE(created_at) AS entry_date,
             TIME(created_at) AS entry_time,
             created_at AS local_created_at
      FROM food_entries
      WHERE $where
      ORDER BY created_at DESC, id DESC
      LIMIT ? OFFSET ?";

$pdo=DB::conn();
$st=$pdo->prepare($sql);
$idx=1; 
foreach($params as $p){ $st->bindValue($idx++,$p); }
$st->bindValue($idx++,$per,PDO::PARAM_INT);
$st->bindValue($idx++,$offset,PDO::PARAM_INT);
$st->execute(); 
$rows=$st->fetchAll();

$total=(int)$pdo->query("SELECT FOUND_ROWS() AS t")->fetch()['t'];
$has_more = $offset + $per < $total;

echo json_encode([
    'data'=>$rows,
    'page'=>$page,
    'per_page'=>$per,
    'total'=>$total,
    'has_more'=>$has_more,
    'timezone'=>'Asia/Kolkata'
], JSON_UNESCAPED_UNICODE);