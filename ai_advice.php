<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../services/AiClient.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$item = trim((string)($in['item'] ?? ''));
$quantity = trim((string)($in['quantity'] ?? ''));
if ($item==='') { echo json_encode(['error'=>'invalid_input']); exit; }

$prompt = "You are a nutrition coach. Answer in STRICT JSON as:
{ \"recommendation\": \"yes\"|\"limit\"|\"no\", \"reason\": string, \"suggested_amount\": string }
Consider user's current day macros (assume a standard budget), timing, and sugar/protein balance.
Item: $item
Quantity: $quantity";

$resp = AiClient::chatJson($prompt);
$rec = strtolower((string)($resp['recommendation'] ?? 'limit'));
if (!in_array($rec, ['yes','limit','no'], true)) $rec='limit';

echo json_encode([
  'recommendation'=>$rec,
  'reason'=>(string)($resp['reason'] ?? 'balance your macros'),
  'suggested_amount'=>(string)($resp['suggested_amount'] ?? 'small portion')
], JSON_UNESCAPED_UNICODE);
