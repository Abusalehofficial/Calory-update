<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }
$uid=(int)$_SESSION['uid'];
$id=(int)($_GET['id']??0);
if($id<=0){ echo json_encode(['error'=>'invalid']); exit; }

$st=DB::conn()->prepare("DELETE FROM food_entries WHERE id=? AND user_id=?");
$st->execute([$id,$uid]);
echo json_encode(['ok'=> ($st->rowCount()>0) ]);
