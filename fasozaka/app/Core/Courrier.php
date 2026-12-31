<?php
declare(strict_types=1);

/**
 * FasoZaka — Envoi des e-mails
 * app/Core/Courrier.php
 *
 * MAILER_MODE=simulation : les messages sont écrits dans storage/logs/mailer.log
 * (aucun serveur SMTP n'est configuré sur WampServer par défaut).
 * MAILER_MODE=mail : utilise la fonction mail() de PHP (SMTP configuré dans php.ini).
 */

function envoyer_courrier(string $destinataire, string $objet, string $corps): bool
{
    $de = sprintf('%s <%s>', config('MAILER_FROM_NAME', 'FasoZaka'), config('MAILER_FROM', 'noreply@fasozaka.bf'));

    if (config('MAILER_MODE', 'simulation') === 'mail') {
        $entetes = "From: {$de}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        return mail($destinataire, '=?UTF-8?B?' . base64_encode($objet) . '?=', $corps, $entetes);
    }

    $dossier = DOSSIER_STOCKAGE . '/logs';
    if (!is_dir($dossier)) {
        mkdir($dossier, 0775, true);
    }
    $trace = sprintf("[%s] De: %s | À: %s | Objet: %s\n%s\n%s\n", date('Y-m-d H:i:s'), $de, $destinataire, $objet, $corps, str_repeat('-', 60));
    return file_put_contents($dossier . '/mailer.log', $trace, FILE_APPEND | LOCK_EX) !== false;
}

/** Canal enregistré dans la table `relances`. */
function canal_courrier(): string
{
    return config('MAILER_MODE', 'simulation') === 'mail' ? 'email' : 'simule';
}
