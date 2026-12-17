<?php

// ① walk.php(散歩中の画面)から届いた値を受け取る
// (float) (int) は数字にする書き方 / ?? は「届いていなければ右を使う」という意味
$place = $_POST["place"] ?? "";
$artist = $_POST["artist"] ?? "";
$km = (float)($_POST["km"] ?? 0);
$kcal = (int)($_POST["kcal"] ?? 0);
$plan_json = $_POST["plan"] ?? "[]";
$route_json = $_POST["route"] ?? "[]";  // 道の形(地図に描く点の並び)

// ② JSON の文字列を配列に戻す(plan.php の json_encode の反対)
$plan = json_decode($plan_json, true);
// 正しく戻せなかったときは空の配列にする
if (!is_array($plan)) {
  $plan = [];
}

// 歩いた時間(分)
// 時速4kmで計算する
$minutes = $km / 4 * 60;

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <!-- 文字コードを UTF-8 にする(日本語が文字化けしないように) -->
    <meta charset="UTF-8">
    <!-- スマホで見たときに画面の幅に合わせて表示する -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <!-- 地図を表示する Leaflet の見た目 -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="css/style.css">
    <!-- ブラウザのタブに出る名前 -->
    <title>今日のまとめ | Sound Walk</title>
</head>
<body>
    <main>
        <p class="app-name">Sound Walk</p>

        <!-- 散歩のあとの画面 -->
        <!-- 散歩の前の画面(プラン)は濃いカードで「これから歩く距離」を見せる -->
        <!-- この画面は濃いカードを使わず、歩き終わった印と数字で「歩いた結果」に見せる -->
        <p class="done-badge">✓ 散歩完了</p>
        <h1>おつかれさまでした</h1>
        <p class="done-sub"><?php echo date('Y.m.d'); ?> ・ <?php echo htmlspecialchars($place); ?> から ・ <?php echo htmlspecialchars($artist); ?> と歩きました</p>

        <!-- 歩いた距離・時間・カロリーを横に並べる -->
        <div class="stats stats-3">
            <div>
                <p class="stat-num"><?php echo round($km, 1); ?><small>km</small></p>
                <p class="stat-label">歩いた距離</p>
            </div>
            <div>
                <p class="stat-num"><?php echo round($minutes); ?><small>分</small></p>
                <p class="stat-label">歩いた時間</p>
            </div>
            <?php if ($kcal > 0) { ?>
                <div>
                    <p class="stat-num"><?php echo $kcal; ?><small>kcal</small></p>
                    <p class="stat-label">消費カロリー</p>
                </div>
            <?php } ?>
        </div>


        <!-- 歩いた道 -->
        <h2>歩いた道</h2>
        <div id="map" class="map"></div>

        <!-- 写真とコメントを付けて保存する -->
        <!-- 写真を送るときは enctype="multipart/form-data" を付ける(付けないとファイルが届かない) -->
        <!-- 流れた曲の一覧もこのフォームの中に入れて、「記録する」ボタンをいちばん下に置く -->
        <form action="create.php" method="post" enctype="multipart/form-data">

            <!-- 写真 -->
            <!-- accept="image/*" は写真だけを選べるようにする / multiple は何枚も選べるようにする -->
            <!-- name="photos[]" の [] は「何枚も送る」という意味(PHP では配列で届く) -->
            <h2>今日の写真</h2>
            <label for="photos" class="photo-pick">写真を選ぶ(6枚まで)</label>
            <input type="file" name="photos[]" id="photos" accept="image/*" multiple class="visually-hidden">
            <!-- 選んだ写真の小さな見本(下の JavaScript で入れる) -->
            <div class="photo-grid" id="photo-preview"></div>

            <!-- コメント -->
            <!-- コメントは書きたい人だけなので required は付けない -->
            <label for="comment">ひとこと(書かなくても大丈夫です)</label>
            <textarea name="comment" id="comment" placeholder="例:夕焼けと夜に駆けるがぴったりだった"></textarea>

            <!-- どこでどの曲が流れたか -->
            <!-- 曲が多いと長くなるので、details で最初はたたんでおく(押すと開く) -->
            <details class="fold">
            <summary>流れた曲 <?php echo count($plan); ?>曲</summary>
            <ol class="list">
                <?php foreach ($plan as $item) { ?>
                    <?php $rarity = (int)$item["rarity"]; ?>
                    <li>
                        <img src="<?php echo htmlspecialchars($item["artwork"]); ?>" alt="">
                        <div class="body">
                            <p class="title"><?php echo htmlspecialchars($item["song"]); ?></p>
                            <p class="meta">
                                <?php echo htmlspecialchars($item["start_km"]); ?>〜<?php echo htmlspecialchars($item["end_km"]); ?>km
                                <span class="rate"><?php echo str_repeat("★", $rarity); ?><span class="off"><?php echo str_repeat("★", 5 - $rarity); ?></span></span>
                            </p>
                        </div>
                        <!-- Spotify の検索結果を開くリンク(APIは使わない) -->
                        <!-- target="_blank" は新しいタブで開く / rel="noopener" は開いた先からこのページを操作させない安全のための設定 -->
                        <a class="spotify" href="https://open.spotify.com/search/<?php echo rawurlencode($item["song"] . " " . $item["artist"]); ?>" target="_blank" rel="noopener">Spotify</a>
                    </li>
                <?php } ?>
            </ol>
            </details>

            <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
            <input type="hidden" name="km" value="<?php echo $km; ?>">
            <input type="hidden" name="kcal" value="<?php echo $kcal; ?>">
            <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist); ?>">
            <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan_json); ?>">
            <input type="hidden" name="route" value="<?php echo htmlspecialchars($route_json); ?>">
            <button type="submit">記録する</button>
        </form>
    </main>

    <!-- 地図を表示する Leaflet の本体 -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // 歩いた道を地図に描く
        // json_decode と json_encode を通して、正しい形のデータだけを JavaScript に渡す
        const points = <?php echo json_encode(json_decode($route_json, true) ?? []); ?>;
        const map = L.map("map");
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap",
        }).addTo(map);
        if (points.length > 0) {
            const line = L.polyline(points, { color: "#121214", weight: 5 }).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [24, 24] });
        } else {
            // 道のデータがないときは日本全体を出す
            map.setView([36, 138], 4);
        }

        // ===== 写真を選んだとき =====
        // スマホの写真は1枚が数MBと大きいので、送る前に小さくする(長い辺を1600pxまで)
        // 小さくした写真で選んだ写真を入れかえて、見本も表示する
        const photoInput = document.querySelector("#photos");
        const preview = document.querySelector("#photo-preview");

        // 1枚の写真を小さくした JPEG に作り直す
        // async / await は「終わるまで待つ」書き方
        async function shrink(file) {
            // createImageBitmap で写真を読み込む
            const image = await createImageBitmap(file);
            const scale = Math.min(1, 1600 / Math.max(image.width, image.height));
            // canvas(絵を描ける板)に小さくして描く
            const canvas = document.createElement("canvas");
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);
            canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);
            // canvas を JPEG(画質80%)のファイルにする
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.8));
            return new File([blob], "photo.jpg", { type: "image/jpeg" });
        }

        photoInput.addEventListener("change", async () => {
            // 6枚より多く選んだときは最初の6枚だけにする
            // Array.from は選んだファイルの並びを配列にする / slice(0, 6) は先頭から6つ
            const files = Array.from(photoInput.files).slice(0, 6);
            // DataTransfer はファイルの入れ物(これを使うと input の中身を入れかえられる)
            const box = new DataTransfer();
            preview.innerHTML = "";
            for (const file of files) {
                try {
                    const small = await shrink(file);
                    box.items.add(small);
                    // 見本の小さな写真を表示する
                    const img = document.createElement("img");
                    img.src = URL.createObjectURL(small);
                    preview.appendChild(img);
                } catch (e) {
                    // 読み込めない写真は飛ばす
                }
            }
            photoInput.files = box.files;
        });
    </script>
</body>
</html>
