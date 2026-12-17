<?php
// 1回の散歩を1枚のカードにして、ここにためていく(新しい順に並べるため配列にする)
$cards = [];

// 保存した散歩の記録を開く
// まだ1回も保存していないとファイルがないので file_exists で確かめる
if (file_exists("data/walk.txt")) {
  // "r" は読むだけのモード
  $file = fopen("data/walk.txt", "r");
  // 読んでいる間にほかの人が書きかえないように鍵をかける
  // LOCK_SH は「読む人どうしは同時に読んでよい」鍵
  flock($file, LOCK_SH);

  // fgets で1行ずつ読む
  // 読む行がなくなったらくり返しが終わる
  while ($line = fgets($file)) {
    // 1行を | のところで切り分けて配列にする
    // 3つ目の 8 は「8つまでに分ける」という意味で、最後の JSON の中に | があっても切られない
    // [0]日付 [1]出発地点 [2]距離 [3]kcal [4]アーティスト [5]コメント [6]道(JSON) [7]曲のプラン(JSON)
    $data = explode("|", trim($line), 8);
    // 【確認用】切り分けた中身を表示する
    //var_dump($data);

    // 8つに分かれなかった行(古い形や空の行)は飛ばす
    if (count($data) < 8) {
      continue;
    }

    // 曲のプランの JSON を配列に戻す
    $plan = json_decode($data[7], true);
    if (!is_array($plan)) {
      $plan = [];
    }

    // 1回の散歩を1つの <li> にする
    // 中身はそれぞれ htmlspecialchars で < や > などを文字に変えてから入れる
    $card = "<li class=\"walk\">";
    // 上の段:日付と距離
    $card .= "<div class=\"walk-head\">";
    $card .= "<p class=\"date\">" . htmlspecialchars($data[0]) . "</p>";
    $card .= "<p class=\"km\">" . round((float)$data[2], 1) . "<small>km</small></p>";
    $card .= "</div>";
    $card .= "<p class=\"place\">" . htmlspecialchars($data[1]) . " から</p>";
    // アーティストとカロリー(カロリーは計算できたときだけ)
    $info = htmlspecialchars($data[4]);
    if ((int)$data[3] > 0) {
      $info .= " ・約" . (int)$data[3] . "kcal";
    }
    $card .= "<p class=\"info\">" . $info . "</p>";

    // 歩いた道の小さな地図
    // 道の点の並びを data-route に入れておき、下の JavaScript で地図に描く
    $card .= "<div class=\"map mini-map\" data-route=\"" . htmlspecialchars($data[6]) . "\"></div>";

    // 区間ごとの曲の一覧
    $card .= "<ol class=\"list\">";
    foreach ($plan as $item) {
      $rarity = (int)$item["rarity"];
      $card .= "<li>";
      $card .= "<div class=\"body\">";
      $card .= "<p class=\"title\">" . htmlspecialchars($item["song"]) . "</p>";
      // レア度:str_repeat で ★ をレア度の数だけくり返す(3 → ★★★)
      // 残りは薄い★にする
      $card .= "<p class=\"meta\">" . htmlspecialchars($item["start_km"]) . "km〜 ";
      $card .= "<span class=\"rate\">" . str_repeat("★", $rarity) . "<span class=\"off\">" . str_repeat("★", 5 - $rarity) . "</span></span></p>";
      $card .= "</div>";
      $card .= "</li>";
    }
    $card .= "</ol>";

    // コメントは書いてあるときだけ出す
    if ($data[5] != "") {
      $card .= "<p class=\"comment\">" . htmlspecialchars($data[5]) . "</p>";
    }
    $card .= "</li>";

    $cards[] = $card;
  }

  // 鍵を外してファイルを閉じる
  flock($file, LOCK_UN);
  fclose($file);
}

// array_reverse で順番を逆にして新しい散歩を上にする
// implode で配列をつないで1つの文字列にする
$str = implode("", array_reverse($cards));

// まだ記録がないとき
if ($str == "") {
  $str = "<li class=\"walk info\">まだ散歩の記録がありません</li>";
}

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
    <title>散歩の記録 | Sound Walk</title>
</head>
<body>
    <main>
        <p class="app-name">Sound Walk</p>
        <h1>散歩の記録</h1>
        <!-- 新しく散歩を始めるリンク -->
        <a class="button" href="start.php">散歩に出かける</a>
        <h2>これまでの散歩</h2>

        <!-- 上のPHPで作った記録の並びをここにまとめて表示する -->
        <ul class="walk-list">
            <?php echo $str; ?>
        </ul>

        <a class="sub-link" href="index.php">使い方を見る</a>
    </main>

    <!-- 地図を表示する Leaflet の本体 -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // 記録ごとの小さな地図に歩いた道を描く
        document.querySelectorAll(".mini-map").forEach((box) => {
            // data-route に入れた JSON の文字列を配列に戻す
            const points = JSON.parse(box.dataset.route);
            // 小さな地図なので動かしたり拡大したりできないようにする
            const map = L.map(box, {
                zoomControl: false, dragging: false, scrollWheelZoom: false,
                doubleClickZoom: false, touchZoom: false, boxZoom: false, keyboard: false,
                attributionControl: false,
            });
            L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19 }).addTo(map);
            if (points.length > 0) {
                const line = L.polyline(points, { color: "#121214", weight: 4 }).addTo(map);
                map.fitBounds(line.getBounds(), { padding: [12, 12] });
            }
        });
    </script>
</body>
</html>
