<?php
declare(strict_types=1);

/**
 * FasoZaka — Accès à la base de données (PDO, requêtes préparées uniquement)
 * app/Core/Base.php
 */

/** Connexion PDO unique (paresseuse). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        config('DB_HOST', '127.0.0.1'),
        config('DB_PORT', '3306'),
        config('DB_NAME', 'fasozaka'),
        config('DB_CHARSET', 'utf8mb4')
    );

    $pdo = new PDO($dsn, config('DB_USER', 'root'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

/** Exécute une requête préparée et retourne le PDOStatement. */
function requete(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Retourne toutes les lignes. */
function lignes(string $sql, array $params = []): array
{
    return requete($sql, $params)->fetchAll();
}

/** Retourne une seule ligne ou null. */
function ligne(string $sql, array $params = []): ?array
{
    $resultat = requete($sql, $params)->fetch();
    return $resultat === false ? null : $resultat;
}

/** Retourne la première colonne de la première ligne. */
function valeur(string $sql, array $params = []): mixed
{
    $resultat = requete($sql, $params)->fetchColumn();
    return $resultat === false ? null : $resultat;
}

/** Insère et retourne l'identifiant créé. */
function inserer(string $table, array $donnees): int
{
    $colonnes = array_keys($donnees);
    $sql = sprintf(
        'INSERT INTO `%s` (`%s`) VALUES (%s)',
        $table,
        implode('`, `', $colonnes),
        implode(', ', array_map(static fn (string $c): string => ':' . $c, $colonnes))
    );
    requete($sql, $donnees);
    return (int) db()->lastInsertId();
}

/** Exécute un bloc dans une transaction (annulation automatique en cas d'erreur). */
function transaction(callable $bloc): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $resultat = $bloc($pdo);
        $pdo->commit();
        return $resultat;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Vérifie que la base est joignable et installée (table utilisateurs présente). */
function base_disponible(): bool
{
    try {
        return (bool) valeur("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateurs'");
    } catch (Throwable) {
        return false;
    }
}
