<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_login();

$error = (string)($_GET['error'] ?? '');
$currentUser = current_user();
$dogruns = db_fetch_dogruns();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (($_GET['action'] ?? '') === 'search') {
    header('Content-Type: application/json; charset=UTF-8');

    $keyword = trim((string)($_GET['q'] ?? ''));
    if ($keyword === '') {
        echo json_encode([]);
        exit;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: DogrunRatingApp/1.0 (local school app)\r\n",
            'timeout' => 8,
        ],
    ]);

    $normalizedKeyword = trim(preg_replace('/[　\s]+/u', ' ', $keyword) ?? $keyword);
    $searchTerms = [$normalizedKeyword];
    $parts = preg_split('/[　\s]+/u', $normalizedKeyword) ?: [];
    while (count($parts) > 1 && count($searchTerms) < 4) {
        array_pop($parts);
        $term = implode(' ', $parts);
        if ($term !== '' && !in_array($term, $searchTerms, true)) {
            $searchTerms[] = $term;
        }
    }
    $lastError = false;

    foreach ($searchTerms as $term) {
        $query = http_build_query([
            'format' => 'json',
            'addressdetails' => '1',
            'limit' => '5',
            'countrycodes' => 'jp',
            'q' => $term,
        ]);

        $response = @file_get_contents("https://nominatim.openstreetmap.org/search?{$query}", false, $context);
        if ($response === false) {
            $lastError = true;
            continue;
        }

        $results = json_decode($response, true);
        if (!is_array($results)) {
            $lastError = true;
            continue;
        }

        if (count($results) > 0) {
            foreach ($results as &$result) {
                $result['source_query'] = $term;
                $result['query_was_simplified'] = $term !== $normalizedKeyword;
            }
            unset($result);

            echo json_encode($results, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($lastError) {
        http_response_code(502);
        echo json_encode(['error' => 'search_failed'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ドッグラン評価アプリ | 登録</title>
    <style>
        :root {
            --bg: #f7f8f4;
            --panel: #ffffff;
            --ink: #1f2a24;
            --muted: #637064;
            --line: #d9e0d7;
            --brand: #2f7355;
            --brand-dark: #225940;
            --accent: #d78a35;
            --soft: #eef4ea;
            --danger: #9a3d2f;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background:
                linear-gradient(90deg, rgba(116, 78, 42, 0.26) 0 10px, rgba(163, 119, 72, 0.18) 10px 14px, transparent 14px 64px),
                linear-gradient(180deg, transparent 0 78px, rgba(116, 78, 42, 0.28) 78px 94px, transparent 94px 146px, rgba(116, 78, 42, 0.22) 146px 160px, transparent 160px),
                linear-gradient(90deg, transparent 0 7px, rgba(255, 244, 220, 0.16) 7px 9px, transparent 9px 64px),
                radial-gradient(ellipse at bottom, rgba(80, 142, 76, 0.30), transparent 58%),
                linear-gradient(180deg, #edf5e6 0%, #d2e7c1 48%, #a9d28b 100%);
            background-size: 64px 100%, 100% 240px, 64px 100%, auto, auto;
            color: var(--ink);
            font-family: "Helvetica Neue", Arial, "Hiragino Sans", Meiryo, sans-serif;
            line-height: 1.65;
            min-height: 100vh;
            position: relative;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background:
                radial-gradient(ellipse 13px 10px at 39px 56px, rgba(47, 83, 55, 0.14) 0 68%, transparent 72%),
                radial-gradient(circle 5px at 23px 36px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 34px 28px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 46px 28px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(circle 5px at 57px 36px, rgba(47, 83, 55, 0.12) 0 72%, transparent 76%),
                radial-gradient(ellipse 12px 9px at 105px 100px, rgba(47, 83, 55, 0.10) 0 68%, transparent 72%),
                radial-gradient(circle 4px at 90px 82px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 100px 74px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 111px 74px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%),
                radial-gradient(circle 4px at 121px 82px, rgba(47, 83, 55, 0.09) 0 72%, transparent 76%);
            background-size: 150px 130px;
            opacity: 0.9;
        }

        header,
        main {
            position: relative;
            z-index: 1;
        }

        header {
            background: #243b30;
            color: #fff;
            padding: 28px max(20px, 7vw);
        }

        header h1 {
            margin: 0;
            font-size: clamp(26px, 4vw, 42px);
            letter-spacing: 0;
        }

        header p {
            max-width: 760px;
            margin: 8px 0 0;
            color: #dbe7dd;
        }

        nav {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        nav a,
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 16px;
            border: 0;
            border-radius: 6px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        nav a.secondary,
        .button.secondary {
            background: #fff;
            color: #243b30;
        }

        .auth-status {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            margin-top: 16px;
            padding: 0 14px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-weight: 700;
        }

        .button:disabled {
            background: #9aa79d;
            cursor: not-allowed;
        }

        main {
            width: min(1120px, calc(100% - 32px));
            margin: 28px auto 56px;
        }

        section {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 22px;
        }

        h2 {
            margin: 0 0 14px;
            font-size: 22px;
        }

        h3 {
            margin: 22px 0 10px;
            font-size: 18px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: 700;
        }

        input[type="text"],
        textarea,
        select {
            width: 100%;
            min-height: 44px;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 10px 12px;
            background: #fff;
            color: var(--ink);
            font: inherit;
        }

        textarea {
            min-height: 96px;
            resize: vertical;
        }

        .search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
        }

        #map {
            width: 100%;
            height: 360px;
            min-height: 360px;
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
            background: #e3e8dd;
        }

        #map iframe,
        .map-frame {
            width: 100%;
            height: 100%;
            border: 0;
            display: block;
        }

        .result-list {
            display: grid;
            gap: 8px;
            margin-top: 12px;
        }

        .result-button {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            padding: 12px;
            text-align: left;
            color: var(--ink);
            cursor: pointer;
            font: inherit;
        }

        .result-button:hover {
            border-color: var(--brand);
            background: var(--soft);
        }

        .selected-place {
            margin: 16px 0 0;
            padding: 14px;
            border-radius: 6px;
            background: var(--soft);
            border: 1px solid #cddbc9;
        }

        .note {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .warning {
            color: var(--danger);
            font-weight: 700;
        }

        .alert {
            margin: 0 0 18px;
            border: 1px solid #e0b7ad;
            border-radius: 6px;
            background: #fbefeb;
            color: var(--danger);
            padding: 12px 14px;
            font-weight: 700;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .choice {
            display: flex;
            align-items: center;
            min-height: 44px;
            gap: 8px;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 10px;
            background: #fff;
            font-weight: 500;
        }

        .choice input {
            margin: 0;
        }

        .inline-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        @media (max-width: 880px) {
            .options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>あなたにぴったりなドッグランを探そう</h1>
        <p>地図で場所を確認してから、設備や使いやすさをアンケート形式で登録します。</p>
        <nav>
            <a href="index.php">登録</a>
            <a class="secondary" href="read.php">一覧を見る</a>
            <a class="secondary" href="logout.php">ログアウト</a>
        </nav>
        <?php if ($currentUser !== null && ((int)$currentUser['is_admin']) === 1): ?>
            <div class="auth-status">管理者_<?php echo h((string)$currentUser['name']); ?>さん、こんにちは。</div>
        <?php elseif ($currentUser !== null): ?>
            <div class="auth-status"><?php echo h((string)$currentUser['name']); ?>さん、こんにちは。</div>
        <?php endif; ?>
    </header>

    <main>
        <section>
            <h2>ドッグランを登録</h2>
            <?php if ($error !== ''): ?>
                <div class="alert">
                    <?php if ($error === 'areas'): ?>
                        犬サイズエリアが分かれている場合は、大型犬用・中型犬用・小型犬用のいずれかを選択してください。
                    <?php elseif ($error === 'place'): ?>
                        場所を検索して、地図上の候補を選択してください。
                    <?php else: ?>
                        必須項目を入力してください。
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div>
                <label for="placeKeyword">場所を検索</label>
                <div class="search-row">
                    <input type="text" id="placeKeyword" placeholder="例：神代植物公園 ドッグラン">
                    <button class="button" type="button" id="searchButton">検索</button>
                </div>
                <p class="note">検索候補から正しい場所を選ぶと、地図にピンが表示されます。</p>
                <div id="searchResults" class="result-list"></div>
            </div>

            <h3>地図確認</h3>
            <div id="map">
                <iframe
                    id="mapFrame"
                    class="map-frame"
                    title="地図"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    src="https://www.openstreetmap.org/export/embed.html?bbox=139.757125%2C35.671236%2C139.777125%2C35.691236&amp;layer=mapnik&amp;marker=35.681236%2C139.767125">
                </iframe>
            </div>
            <div id="selectedPlace" class="selected-place">まだ場所が選択されていません。</div>
            <div id="existingNotice"></div>

            <form action="write.php" method="post" id="dogrunForm">
                <input type="hidden" name="existing_id" id="existingId">
                <input type="hidden" name="place_name" id="placeName">
                <input type="hidden" name="address" id="address">
                <input type="hidden" name="lat" id="lat">
                <input type="hidden" name="lng" id="lng">

                <h3>アンケート項目</h3>

                <label for="size">ドッグランの広さ</label>
                <select name="size" id="size" required>
                    <option value="">選択してください</option>
                    <option value="tennis_under">テニスコート約1面以下</option>
                    <option value="tennis_1">テニスコート約1面分</option>
                    <option value="tennis_2">テニスコート約2面分</option>
                    <option value="tennis_more">それ以上</option>
                </select>

                <label for="surface">サーフェス</label>
                <select name="surface" id="surface" required>
                    <option value="">選択してください</option>
                    <option value="grass">芝生</option>
                    <option value="soil">土</option>
                    <option value="asphalt">アスファルト</option>
                    <option value="other">その他</option>
                </select>

                <label>100m以内のお手洗い</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="toilet" value="yes" required> 有</label>
                    <label class="choice"><input type="radio" name="toilet" value="no"> 無</label>
                </div>

                <label>200m以内の駐車場</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="parking" value="yes" required> 有</label>
                    <label class="choice"><input type="radio" name="parking" value="no"> 無</label>
                </div>

                <label>犬サイズエリア</label>
                <div class="options">
                    <label class="choice"><input type="radio" name="area_separated" value="no" checked> 分かれていない</label>
                    <label class="choice"><input type="radio" name="area_separated" value="yes"> 分かれている</label>
                </div>

                <div id="dogAreaOptions">
                    <label>分かれているエリア</label>
                    <div class="options">
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="large"> 大型犬用</label>
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="medium"> 中型犬用</label>
                        <label class="choice"><input type="checkbox" name="dog_areas[]" value="small"> 小型犬用</label>
                    </div>
                </div>

                <label for="goodComment">goodコメント</label>
                <textarea name="good_comment" id="goodComment" placeholder="良かったところ、安心できたところなど"></textarea>

                <label for="badComment">badコメント</label>
                <textarea name="bad_comment" id="badComment" placeholder="気になったところ、改善してほしいところなど"></textarea>

                <div class="inline-actions">
                    <button class="button" type="submit" id="submitButton" disabled>登録する</button>
                    <a class="button secondary" href="read.php">登録済み一覧</a>
                </div>
            </form>
        </section>

    </main>

    <script>
        const existingDogruns = <?php echo json_encode($dogruns, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const placeKeyword = document.getElementById('placeKeyword');
        const searchButton = document.getElementById('searchButton');
        const searchResults = document.getElementById('searchResults');
        const selectedPlace = document.getElementById('selectedPlace');
        const existingNotice = document.getElementById('existingNotice');
        const submitButton = document.getElementById('submitButton');
        const dogrunForm = document.getElementById('dogrunForm');
        const dogAreaOptions = document.getElementById('dogAreaOptions');
        const mapFrame = document.getElementById('mapFrame');

        const fields = {
            existingId: document.getElementById('existingId'),
            placeName: document.getElementById('placeName'),
            address: document.getElementById('address'),
            lat: document.getElementById('lat'),
            lng: document.getElementById('lng')
        };

        function distanceMeters(lat1, lng1, lat2, lng2) {
            const radius = 6371000;
            const toRad = value => value * Math.PI / 180;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) ** 2
                + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
            return radius * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function nearestExisting(lat, lng) {
            let nearest = null;
            existingDogruns.forEach(dogrun => {
                const distance = distanceMeters(Number(dogrun.lat), Number(dogrun.lng), lat, lng);
                if (distance <= 200 && (!nearest || distance < nearest.distance)) {
                    nearest = { dogrun, distance };
                }
            });
            return nearest;
        }

        function mapEmbedUrl(lat, lng) {
            const span = 0.01;
            const bbox = [lng - span, lat - span, lng + span, lat + span].join(',');
            const params = new URLSearchParams({
                bbox,
                layer: 'mapnik',
                marker: `${lat},${lng}`
            });
            return `https://www.openstreetmap.org/export/embed.html?${params.toString()}`;
        }

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        function selectPlace(result) {
            const lat = Number(result.lat);
            const lng = Number(result.lon);
            const name = result.name || result.display_name.split(',')[0];
            const address = result.display_name;
            const existing = nearestExisting(lat, lng);

            fields.placeName.value = name;
            fields.address.value = address;
            fields.lat.value = lat;
            fields.lng.value = lng;
            fields.existingId.value = existing ? existing.dogrun.id : '';
            mapFrame.src = mapEmbedUrl(lat, lng);
            selectedPlace.innerHTML = `<strong>${escapeHtml(name)}</strong><br>${escapeHtml(address)}`;
            existingNotice.innerHTML = existing
                ? `<div class="selected-place"><strong>登録済み候補があります。</strong><br>${escapeHtml(existing.dogrun.name)} に約${Math.round(existing.distance)}mの近さです。今回の回答はこの場所の履歴として追記されます。</div>`
                : '<p class="note">未登録の場所として新規登録されます。</p>';

            submitButton.disabled = false;
        }

        searchButton.addEventListener('click', async () => {
            const keyword = placeKeyword.value.trim();
            if (!keyword) {
                searchResults.innerHTML = '<p class="warning">検索キーワードを入力してください。</p>';
                return;
            }

            searchButton.disabled = true;
            searchResults.innerHTML = '<p class="note">検索しています...</p>';

            try {
                const params = new URLSearchParams({ action: 'search', q: keyword });
                const response = await fetch(`index.php?${params.toString()}`);
                if (!response.ok) {
                    throw new Error('search failed');
                }
                const results = await response.json();

                if (!results.length) {
                    searchResults.innerHTML = '<p class="warning">候補が見つかりませんでした。施設名・公園名だけで検索してください。</p>';
                    return;
                }

                searchResults.innerHTML = '';
                results.forEach(result => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'result-button';
                    const queryNote = result.query_was_simplified
                        ? `<br><span class="note">「${escapeHtml(result.source_query)}」で再検索した候補です。</span>`
                        : '';
                    button.innerHTML = `<strong>${escapeHtml(result.name || result.display_name.split(',')[0])}</strong><br>${escapeHtml(result.display_name)}${queryNote}`;
                    button.addEventListener('click', () => selectPlace(result));
                    searchResults.appendChild(button);
                });
            } catch (error) {
                searchResults.innerHTML = '<p class="warning">検索に失敗しました。通信状況を確認してください。</p>';
            } finally {
                searchButton.disabled = false;
            }
        });

        document.querySelectorAll('input[name="area_separated"]').forEach(radio => {
            radio.addEventListener('change', () => {
                const separated = document.querySelector('input[name="area_separated"]:checked').value === 'yes';
                dogAreaOptions.style.opacity = separated ? '1' : '0.48';
                dogAreaOptions.querySelectorAll('input[type="checkbox"]').forEach(input => {
                    input.disabled = !separated;
                    if (!separated) {
                        input.checked = false;
                    }
                });
            });
        });
        document.querySelector('input[name="area_separated"]:checked').dispatchEvent(new Event('change'));

        dogrunForm.addEventListener('submit', event => {
            const separated = document.querySelector('input[name="area_separated"]:checked').value === 'yes';
            const checkedArea = dogAreaOptions.querySelector('input[type="checkbox"]:checked');
            if (separated && !checkedArea) {
                event.preventDefault();
                existingNotice.innerHTML = '<div class="selected-place warning">犬サイズエリアが分かれている場合は、該当するエリアを1つ以上選択してください。</div>';
            }
        });
    </script>
</body>
</html>
