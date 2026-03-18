<?php
// collecte_email.php
declare(strict_types=1);

// 1) Accepter uniquement POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Méthode non autorisée.');
}

// 2) Honeypot anti-bot
if (!empty($_POST['hp_field'] ?? '')) {
  // Bot détecté : on fait comme si tout allait bien
  header('Location: /merci.html');
  exit;
}

// 3) Récupération + validation
$email   = trim((string)($_POST['email'] ?? ''));
$consent = isset($_POST['consent']) ? (int)$_POST['consent'] : 0;

$email   = filter_var($email, FILTER_SANITIZE_EMAIL);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/') . '?e=mail');
  exit;
}
if ($consent !== 1) {
  header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/') . '?e=consent');
  exit;
}

// 4) Dossier de stockage privé
$dir = __DIR__ . '/private';
if (!is_dir($dir)) {
  mkdir($dir, 0755, true);
}

// 5) Écriture CSV (création de l’entête à la première fois)
$file = $dir . '/emails.csv';
$is_new = !file_exists($file);

$fp = fopen($file, 'a');
if ($fp === false) {
  header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/') . '?e=write');
  exit;
}
if ($is_new) {
  fputcsv($fp, ['email', 'date_iso']);
}
date_default_timezone_set('Africa/Casablanca');
fputcsv($fp, [$email, date('Y-m-d H:i:s')]);
fclose($fp);

// 6) Notification (optionnelle) — adaptez l’adresse de réception
$to      = 'contact@clprepas.com';
$subject = 'Nouvelle inscription — CL Prépas';
$body    = "Un visiteur s'est inscrit à la newsletter :\n\nEmail : {$email}\nDate  : " . date('Y-m-d H:i:s');
$headers = 'From: no-reply@clprepas.com' . "\r\n" . 'Reply-To: no-reply@clprepas.com';
@mail($to, $subject, $body, $headers);

// 7) Redirection de succès
header('Location: /merci.html');
exit;
