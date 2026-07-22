<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_login();

function post_string(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function allowed_value(string $value, array $allowed, string $default = ''): string
{
    return in_array($value, $allowed, true) ? $value : $default;
}

function distance_meters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $radius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function score_review(array $review): array
{
    $sizeScores = [
        'tennis_under' => 5,
        'tennis_1' => 10,
        'tennis_2' => 16,
        'tennis_more' => 20,
    ];
    $surfaceScores = [
        'grass' => 20,
        'soil' => 14,
        'asphalt' => 8,
        'other' => 4,
    ];

    $areaCount = count($review['dog_areas']);
    $areaScore = $review['area_separated'] === 'yes' ? min(20, 8 + ($areaCount * 4)) : 0;

    return [
        'size' => $sizeScores[$review['size']] ?? 0,
        'surface' => $surfaceScores[$review['surface']] ?? 0,
        'toilet' => $review['toilet'] === 'yes' ? 15 : 0,
        'parking' => $review['parking'] === 'yes' ? 15 : 0,
        'dog_areas' => $areaScore,
        'good_comment' => $review['good_comment'] !== '' ? 2 : 0,
        'bad_comment' => $review['bad_comment'] !== '' ? -1 : 0,
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$placeName = post_string('place_name');
$address = post_string('address');
$lat = filter_var(post_string('lat'), FILTER_VALIDATE_FLOAT);
$lng = filter_var(post_string('lng'), FILTER_VALIDATE_FLOAT);

if ($placeName === '' || $address === '' || $lat === false || $lng === false) {
    header('Location: index.php?error=place');
    exit;
}

$areaSeparated = allowed_value(post_string('area_separated'), ['yes', 'no'], 'no');
$dogAreas = $_POST['dog_areas'] ?? [];
$dogAreas = is_array($dogAreas) ? $dogAreas : [];
$dogAreas = array_values(array_intersect($dogAreas, ['large', 'medium', 'small']));
if ($areaSeparated === 'no') {
    $dogAreas = [];
}

if ($areaSeparated === 'yes' && count($dogAreas) === 0) {
    header('Location: index.php?error=areas');
    exit;
}

$review = [
    'id' => uniqid('review_', true),
    'created_at' => date('Y-m-d H:i:s'),
    'size' => allowed_value(post_string('size'), ['tennis_under', 'tennis_1', 'tennis_2', 'tennis_more']),
    'surface' => allowed_value(post_string('surface'), ['grass', 'soil', 'asphalt', 'other']),
    'toilet' => allowed_value(post_string('toilet'), ['yes', 'no']),
    'parking' => allowed_value(post_string('parking'), ['yes', 'no']),
    'area_separated' => $areaSeparated,
    'dog_areas' => $dogAreas,
    'good_comment' => post_string('good_comment'),
    'bad_comment' => post_string('bad_comment'),
];

if ($review['size'] === '' || $review['surface'] === '' || $review['toilet'] === '' || $review['parking'] === '') {
    header('Location: index.php?error=required');
    exit;
}

$review['scores'] = score_review($review);
$review['total_score'] = array_sum($review['scores']);

$dogruns = db_fetch_dogruns();
$existingId = post_string('existing_id');
$targetIndex = null;

foreach ($dogruns as $index => $dogrun) {
    if ($existingId !== '' && ($dogrun['id'] ?? '') === $existingId) {
        $targetIndex = $index;
        break;
    }
}

if ($targetIndex === null) {
    foreach ($dogruns as $index => $dogrun) {
        $distance = distance_meters((float)$dogrun['lat'], (float)$dogrun['lng'], (float)$lat, (float)$lng);
        if ($distance <= 200) {
            $targetIndex = $index;
            break;
        }
    }
}

if ($targetIndex === null) {
    $dogrun = [
        'id' => uniqid('dogrun_', true),
        'name' => $placeName,
        'address' => $address,
        'lat' => (float)$lat,
        'lng' => (float)$lng,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
        'reviews' => [$review],
    ];
    db_add_new_dogrun_with_review($dogrun, $review);
    $savedId = urlencode((string)$dogrun['id']);
} else {
    $updatedAt = date('Y-m-d H:i:s');
    $dogrunId = (string)$dogruns[$targetIndex]['id'];
    db_add_review_to_dogrun($dogrunId, $updatedAt, $review);
    $savedId = urlencode($dogrunId);
}
header("Location: read.php?saved=1&id={$savedId}");
exit;
