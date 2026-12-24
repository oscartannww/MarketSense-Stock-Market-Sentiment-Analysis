<?php
declare(strict_types = 1);
require __DIR__.'/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST')json_response(['error' => 'POST required'], 405);
$data = json_decode(file_get_contents('php://input'), true)?:[];
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($data['csrf'] ?? '')))json_response(['error' => 'Invalid security token'], 419);
$companyId = filter_var($data['company_id'] ?? null, FILTER_VALIDATE_INT);
if (!$companyId)json_response(['error' => 'Invalid company'], 422);
$s = db()->prepare('SELECT company_id FROM companies WHERE company_id=?');
$s->execute([$companyId]);
if (!$s->fetchColumn())json_response(['error' => 'Company not found'], 404);
$s = db()->prepare('SELECT favorite_id FROM user_favorite_companies WHERE user_id=? AND company_id=?');
$s->execute([$_SESSION['user_id'], $companyId]);
if ($s->fetchColumn()) {
    $d = db()->prepare('DELETE FROM user_favorite_companies WHERE user_id=? AND company_id=?');
    $d->execute([$_SESSION['user_id'], $companyId]);
    $active = false;
} else {
    $i = db()->prepare('INSERT INTO user_favorite_companies(user_id,company_id) VALUES(?,?)');
    $i->execute([$_SESSION['user_id'], $companyId]);
    $active = true;
}
json_response(['favorite' => $active, 'message' => $active?'Added to favourites.':'Removed from favourites.']);

