<?php
// Formulaire de contact aloservice.net : envoie la demande par e-mail à contact@aloservice.net.
// Fonctionne sur l'hébergement web OVH (fonction mail() de PHP).

declare(strict_types=1);

const DESTINATAIRE = 'contact@aloservice.net';
const EXPEDITEUR   = 'contact@aloservice.net';

function retour(string $page): void {
    header('Location: ' . $page, true, 303);
    exit;
}

function champ(string $nom, int $max = 200): string {
    $v = isset($_POST[$nom]) && is_string($_POST[$nom]) ? trim($_POST[$nom]) : '';
    $v = str_replace(["\r", "\0"], '', $v);
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    retour('index.html#contact');
}

// Piège à robots : champ invisible qui doit rester vide.
if (champ('site_web') !== '') {
    retour('merci.html');
}

$nom        = str_replace("\n", ' ', champ('nom', 120));
$entreprise = str_replace("\n", ' ', champ('entreprise', 160));
$siret      = preg_replace('/\D/', '', champ('siret', 30));
$email      = str_replace("\n", '', champ('email', 160));
$telephone  = preg_replace('/[^0-9+ .()-]/', '', champ('telephone', 30));
$vehicules  = preg_replace('/\D/', '', champ('vehicules', 6));
$besoin     = str_replace("\n", ' ', champ('besoin', 80));
$message    = champ('message', 3000);
$consent    = champ('consentement', 5) !== '';

if ($nom === '' || $telephone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$consent) {
    retour('index.html?erreur=1#contact');
}

$sujet = 'Demande de contact — ' . ($entreprise !== '' ? $entreprise : $nom) . ' — ' . $besoin;

$corps  = "Nouvelle demande depuis aloservice.net\n\n";
$corps .= "Nom : $nom\n";
$corps .= "Entreprise : $entreprise\n";
$corps .= "SIRET : $siret\n";
$corps .= "E-mail : $email\n";
$corps .= "Téléphone : $telephone\n";
$corps .= "Nombre de véhicules : $vehicules\n";
$corps .= "Besoin : $besoin\n\n";
$corps .= "Message :\n" . ($message !== '' ? $message : '(aucun)') . "\n\n";
$corps .= '— Envoyé le ' . date('d/m/Y à H:i') . "\n";

$entetes = [
    'From' => 'Site Alo Services <' . EXPEDITEUR . '>',
    'Reply-To' => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
];

$ok = mail(DESTINATAIRE, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $corps, $entetes);

retour($ok ? 'merci.html' : 'index.html?erreur=2#contact');
