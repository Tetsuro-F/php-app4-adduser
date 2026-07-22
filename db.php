<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Tokyo');

require_once __DIR__ . '/config.php';

// ローカル開発用

// さくらサーバー提出用

function db_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function db_fetch_dogruns(): array
{
    $pdo = db_connection();
    $dogruns = [];

    $dogrunRows = $pdo
        ->query('SELECT * FROM dogruns ORDER BY created_at ASC, id ASC')
        ->fetchAll();

    foreach ($dogrunRows as $row) {
        $dogruns[$row['id']] = [
            'id' => (string)$row['id'],
            'name' => (string)$row['name'],
            'address' => (string)$row['address'],
            'lat' => (float)$row['lat'],
            'lng' => (float)$row['lng'],
            'created_at' => (string)$row['created_at'],
            'updated_at' => (string)$row['updated_at'],
            'reviews' => [],
        ];
    }

    if ($dogruns === []) {
        return [];
    }

    $reviewRows = $pdo
        ->query('SELECT * FROM reviews ORDER BY created_at ASC, id ASC')
        ->fetchAll();

    foreach ($reviewRows as $row) {
        $dogrunId = (string)$row['dogrun_id'];
        if (!isset($dogruns[$dogrunId])) {
            continue;
        }

        $dogAreas = json_decode((string)($row['dog_areas'] ?? '[]'), true);
        if (!is_array($dogAreas)) {
            $dogAreas = [];
        }

        $dogruns[$dogrunId]['reviews'][] = [
            'id' => (string)$row['id'],
            'created_at' => (string)$row['created_at'],
            'size' => (string)$row['size'],
            'surface' => (string)$row['surface'],
            'toilet' => (string)$row['toilet'],
            'parking' => (string)$row['parking'],
            'area_separated' => (string)$row['area_separated'],
            'dog_areas' => array_values($dogAreas),
            'good_comment' => (string)($row['good_comment'] ?? ''),
            'bad_comment' => (string)($row['bad_comment'] ?? ''),
            'scores' => [
                'size' => (int)$row['score_size'],
                'surface' => (int)$row['score_surface'],
                'toilet' => (int)$row['score_toilet'],
                'parking' => (int)$row['score_parking'],
                'dog_areas' => (int)$row['score_dog_areas'],
                'good_comment' => (int)$row['score_good_comment'],
                'bad_comment' => (int)$row['score_bad_comment'],
            ],
            'total_score' => (int)$row['total_score'],
        ];
    }

    return array_values($dogruns);
}

function db_upsert_dogrun(array $dogrun): void
{
    $stmt = db_connection()->prepare(
        'INSERT INTO dogruns (id, name, address, lat, lng, created_at, updated_at)
         VALUES (:id, :name, :address, :lat, :lng, :created_at, :updated_at)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            address = VALUES(address),
            lat = VALUES(lat),
            lng = VALUES(lng),
            created_at = VALUES(created_at),
            updated_at = VALUES(updated_at)'
    );

    $stmt->execute([
        ':id' => (string)$dogrun['id'],
        ':name' => (string)$dogrun['name'],
        ':address' => (string)$dogrun['address'],
        ':lat' => (float)$dogrun['lat'],
        ':lng' => (float)$dogrun['lng'],
        ':created_at' => (string)$dogrun['created_at'],
        ':updated_at' => (string)$dogrun['updated_at'],
    ]);
}

function db_insert_review(string $dogrunId, array $review): void
{
    $scores = $review['scores'] ?? [];
    $dogAreas = $review['dog_areas'] ?? [];
    if (!is_array($dogAreas)) {
        $dogAreas = [];
    }

    $stmt = db_connection()->prepare(
        'INSERT INTO reviews (
            id, dogrun_id, created_at, size, surface, toilet, parking, area_separated,
            dog_areas, score_size, score_surface, score_toilet, score_parking,
            score_dog_areas, score_good_comment, score_bad_comment, total_score,
            good_comment, bad_comment
         )
         VALUES (
            :id, :dogrun_id, :created_at, :size, :surface, :toilet, :parking, :area_separated,
            :dog_areas, :score_size, :score_surface, :score_toilet, :score_parking,
            :score_dog_areas, :score_good_comment, :score_bad_comment, :total_score,
            :good_comment, :bad_comment
         )
         ON DUPLICATE KEY UPDATE
            dogrun_id = VALUES(dogrun_id),
            created_at = VALUES(created_at),
            size = VALUES(size),
            surface = VALUES(surface),
            toilet = VALUES(toilet),
            parking = VALUES(parking),
            area_separated = VALUES(area_separated),
            dog_areas = VALUES(dog_areas),
            score_size = VALUES(score_size),
            score_surface = VALUES(score_surface),
            score_toilet = VALUES(score_toilet),
            score_parking = VALUES(score_parking),
            score_dog_areas = VALUES(score_dog_areas),
            score_good_comment = VALUES(score_good_comment),
            score_bad_comment = VALUES(score_bad_comment),
            total_score = VALUES(total_score),
            good_comment = VALUES(good_comment),
            bad_comment = VALUES(bad_comment)'
    );

    $stmt->execute([
        ':id' => (string)$review['id'],
        ':dogrun_id' => $dogrunId,
        ':created_at' => (string)$review['created_at'],
        ':size' => (string)$review['size'],
        ':surface' => (string)$review['surface'],
        ':toilet' => (string)$review['toilet'],
        ':parking' => (string)$review['parking'],
        ':area_separated' => (string)$review['area_separated'],
        ':dog_areas' => json_encode(array_values($dogAreas), JSON_UNESCAPED_UNICODE),
        ':score_size' => (int)($scores['size'] ?? 0),
        ':score_surface' => (int)($scores['surface'] ?? 0),
        ':score_toilet' => (int)($scores['toilet'] ?? 0),
        ':score_parking' => (int)($scores['parking'] ?? 0),
        ':score_dog_areas' => (int)($scores['dog_areas'] ?? 0),
        ':score_good_comment' => (int)($scores['good_comment'] ?? 0),
        ':score_bad_comment' => (int)($scores['bad_comment'] ?? 0),
        ':total_score' => (int)$review['total_score'],
        ':good_comment' => (string)($review['good_comment'] ?? ''),
        ':bad_comment' => (string)($review['bad_comment'] ?? ''),
    ]);
}

function db_add_new_dogrun_with_review(array $dogrun, array $review): void
{
    $pdo = db_connection();
    $pdo->beginTransaction();

    try {
        db_upsert_dogrun($dogrun);
        db_insert_review((string)$dogrun['id'], $review);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function db_add_review_to_dogrun(string $dogrunId, string $updatedAt, array $review): void
{
    $pdo = db_connection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('UPDATE dogruns SET updated_at = :updated_at WHERE id = :id');
        $stmt->execute([
            ':updated_at' => $updatedAt,
            ':id' => $dogrunId,
        ]);

        db_insert_review($dogrunId, $review);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function db_find_dogrun(string $id): ?array
{
    foreach (db_fetch_dogruns() as $dogrun) {
        if ((string)$dogrun['id'] === $id) {
            return $dogrun;
        }
    }

    return null;
}

function db_update_dogrun_with_review(array $dogrun, array $review): void
{
    $pdo = db_connection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'UPDATE dogruns
             SET name = :name,
                 address = :address,
                 lat = :lat,
                 lng = :lng,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => (string)$dogrun['id'],
            ':name' => (string)$dogrun['name'],
            ':address' => (string)$dogrun['address'],
            ':lat' => (float)$dogrun['lat'],
            ':lng' => (float)$dogrun['lng'],
            ':updated_at' => (string)$dogrun['updated_at'],
        ]);

        if ((string)($review['id'] ?? '') === '') {
            db_insert_review((string)$dogrun['id'], $review);
        } else {
            $scores = $review['scores'] ?? [];
            $dogAreas = $review['dog_areas'] ?? [];
            if (!is_array($dogAreas)) {
                $dogAreas = [];
            }

            $stmt = $pdo->prepare(
                'UPDATE reviews
                 SET dogrun_id = :dogrun_id,
                     size = :size,
                     surface = :surface,
                     toilet = :toilet,
                     parking = :parking,
                     area_separated = :area_separated,
                     dog_areas = :dog_areas,
                     score_size = :score_size,
                     score_surface = :score_surface,
                     score_toilet = :score_toilet,
                     score_parking = :score_parking,
                     score_dog_areas = :score_dog_areas,
                     score_good_comment = :score_good_comment,
                     score_bad_comment = :score_bad_comment,
                     total_score = :total_score,
                     good_comment = :good_comment,
                     bad_comment = :bad_comment
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => (string)$review['id'],
                ':dogrun_id' => (string)$dogrun['id'],
                ':size' => (string)$review['size'],
                ':surface' => (string)$review['surface'],
                ':toilet' => (string)$review['toilet'],
                ':parking' => (string)$review['parking'],
                ':area_separated' => (string)$review['area_separated'],
                ':dog_areas' => json_encode(array_values($dogAreas), JSON_UNESCAPED_UNICODE),
                ':score_size' => (int)($scores['size'] ?? 0),
                ':score_surface' => (int)($scores['surface'] ?? 0),
                ':score_toilet' => (int)($scores['toilet'] ?? 0),
                ':score_parking' => (int)($scores['parking'] ?? 0),
                ':score_dog_areas' => (int)($scores['dog_areas'] ?? 0),
                ':score_good_comment' => (int)($scores['good_comment'] ?? 0),
                ':score_bad_comment' => (int)($scores['bad_comment'] ?? 0),
                ':total_score' => (int)$review['total_score'],
                ':good_comment' => (string)($review['good_comment'] ?? ''),
                ':bad_comment' => (string)($review['bad_comment'] ?? ''),
            ]);

            if ($stmt->rowCount() === 0) {
                db_insert_review((string)$dogrun['id'], $review);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function db_update_dogrun_and_add_review(array $dogrun, array $review): void
{
    $pdo = db_connection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'UPDATE dogruns
             SET name = :name,
                 address = :address,
                 lat = :lat,
                 lng = :lng,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => (string)$dogrun['id'],
            ':name' => (string)$dogrun['name'],
            ':address' => (string)$dogrun['address'],
            ':lat' => (float)$dogrun['lat'],
            ':lng' => (float)$dogrun['lng'],
            ':updated_at' => (string)$dogrun['updated_at'],
        ]);

        db_insert_review((string)$dogrun['id'], $review);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function db_delete_dogrun(string $id): void
{
    $pdo = db_connection();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('DELETE FROM reviews WHERE dogrun_id = :id');
        $stmt->execute([':id' => $id]);

        $stmt = $pdo->prepare('DELETE FROM dogruns WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function db_find_user_by_id(int $id): ?array
{
    $stmt = db_connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function db_find_user_by_login_id(string $loginId): ?array
{
    $stmt = db_connection()->prepare('SELECT * FROM users WHERE login_id = :login_id LIMIT 1');
    $stmt->execute([':login_id' => $loginId]);
    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function db_create_user(string $name, string $loginId, string $passwordHash, bool $isAdmin): int
{
    $stmt = db_connection()->prepare(
        'INSERT INTO users (name, login_id, password_hash, is_admin)
         VALUES (:name, :login_id, :password_hash, :is_admin)'
    );
    $stmt->execute([
        ':name' => $name,
        ':login_id' => $loginId,
        ':password_hash' => $passwordHash,
        ':is_admin' => $isAdmin ? 1 : 0,
    ]);

    return (int)db_connection()->lastInsertId();
}
