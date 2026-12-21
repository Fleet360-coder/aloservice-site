<?php
// Réception du formulaire de contact : envoi à contact@aloservice.net.
// Une copie de secours est gardée 90 jours hors du dossier public.
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Paris');
const DEST = 'contact@aloservice.net';
const BESOINS = ['Gestion de parc complète', 'Conciergerie à la demande', 'Convoyage', 'Audit et conseil', 'Assistant dédié à distance', 'Stockage (ALO Hub)'];

function repondre(int $code, string $msg): void {
    http_response_code($code);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $code === 200, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Contact | Alo Services</title><body style="font-family:system-ui,sans-serif;background:#EFE5D6;color:#2E2A24;padding:48px 20px;text-align:center"><p style="font-size:20px">' . htmlspecialchars($msg) . '</p><p><a href="/#contact" style="color:#8B5A2B">Retour au site</a></p></body></html>';
    }
    exit;
}
function champ(string $nom, int $max): string {
    $v = $_POST[$nom] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) return '';
    return mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v)), 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Location: /#contact', true, 303); exit; }
$ok = 'Merci, votre demande est bien envoyée. Nous vous répondons par e-mail.';
if (champ('site_web', 200) !== '') repondre(200, $ok); // champ piège : robot

$nom = champ('nom', 100);
$email = champ('email', 200);
$besoin = champ('besoin', 60);
$message = $_POST['message'] ?? '';
$message = is_string($message) && mb_check_encoding($message, 'UTF-8')
    ? mb_substr(trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/', '', $message)), 0, 4000) : '';
if ($nom === '') repondre(422, 'Indiquez votre nom.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) repondre(422, 'Indiquez une adresse e-mail valide.');
if (!in_array($besoin, BESOINS, true)) repondre(422, 'Choisissez votre besoin dans la liste.');

$corps = "Nouvelle demande depuis aloservice.net\n\n"
    . "Besoin : $besoin\nNom : $nom\nE-mail : $email\n"
    . 'Téléphone : ' . (champ('telephone', 30) ?: '-') . "\n"
    . 'Entreprise : ' . (champ('entreprise', 150) ?: '-') . "\n"
    . 'SIRET : ' . (champ('siret', 100) ?: '-') . "\n"
    . 'Nombre de véhicules : ' . (champ('vehicules', 6) ?: '-') . "\n\n"
    . "Message :\n" . ($message ?: '-') . "\n\n"
    . 'Reçue le ' . date('d/m/Y à H:i') . ". Répondez à cet e-mail pour écrire au client.\n";

$copie = false;
$dossier = dirname(__DIR__) . '/demandes-contact';
if (is_dir($dossier) || @mkdir($dossier, 0700)) {
    foreach (glob($dossier . '/*.txt') ?: [] as $f) if (filemtime($f) < time() - 90 * 86400) @unlink($f);
    $copie = @file_put_contents($dossier . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt', $corps) !== false;
}
$sujet = mb_encode_mimeheader("Demande site : $besoin - $nom", 'UTF-8', 'B', "\r\n");
$entetes = ['From' => 'Site Alo Services <' . DEST . '>', 'Reply-To' => $email, 'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
$envoye = @mail(DEST, $sujet, chunk_split(base64_encode($corps)), $entetes);
if (!$envoye) {
    error_log('contact.php : echec mail(), copie=' . ($copie ? 'oui' : 'non'));
    repondre(500, "L'envoi n'a pas fonctionné. Écrivez-nous directement à " . DEST . '.');
}
repondre(200, $ok);
