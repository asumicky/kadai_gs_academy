<?php

// 道を探すサービス(OpenRouteService)のキーを読み込む
// キーは GitHub に上げない config.php に書いてある
// config.php がないときはキーを空にする
$ors_key = "";
if (file_exists("config.php")) {
  include("config.php");
}

// ① start.php から届いた値を受け取る
// ?? "" は「届いていなければ空にする」という意味
$place = $_POST["place"] ?? "";
$lat = $_POST["lat"] ?? "";         // 現在地の緯度
$lng = $_POST["lng"] ?? "";         // 現在地の経度
$mode = $_POST["mode"] ?? "km";     // km:距離で決める / kcal:カロリーで決める
$km_input = $_POST["km"] ?? "";
$kcal_input = $_POST["kcal"] ?? "";
$weight = $_POST["weight"] ?? "";
$artist_input = $_POST["artist"] ?? "";
// 画面に出すアーティスト名(あとで iTunes での正式な名前に置きかえる)
$artist = $artist_input;

// 計算に使う決まった数字
$speed = 4;   // 歩く速さ(時速4km)
$mets = 3.5;  // 時速4kmで歩くときの運動の強さ(METs)

// うまくいかなかったときに画面に出すメッセージ(最初は空)
$error = "";

// ② 歩く距離を決める
// 消費kcal = 1.05 × METs × 時間 × 体重 の式を使う
$km = 0;
if ($mode == "kcal") {
  // カロリーで決めるときは式を逆にして時間を出し、時間 × 速さで距離にする
  if ($kcal_input == "" || $weight == "") {
    $error = "消費したいカロリーと体重を入力してください";
  } else {
    $hours = (float)$kcal_input / (1.05 * $mets * (float)$weight);
    $km = $hours * $speed;
  }
} else {
  // 距離で決めるときは入力された距離をそのまま使う
  if ($km_input == "") {
    $error = "歩きたい距離を入力してください";
  } else {
    $km = (float)$km_input;
  }
}

// 距離が長すぎるときは止める
if ($error == "" && ($km <= 0 || $km > 20)) {
  $error = "今の条件だと約" . round($km, 1) . "kmになります。20km以内になるように入力し直してください";
}

// 道を探すには現在地とキーが必要
if ($error == "" && ($lat == "" || $lng == "")) {
  $error = "「現在地」を押してから、散歩プランを作ってください";
}

// ③ iTunes でアーティストの曲を探す
// attribute=artistTerm:アーティスト名で探す / limit=50:最大50曲
if ($error == "") {
  $url = "https://itunes.apple.com/search?term=" . urlencode($artist_input) . "&media=music&entity=song&attribute=artistTerm&limit=50&country=JP";
  // @ を付けるとつながらなかったときの警告を画面に出さない(下で false かどうかを調べる)
  $json = @file_get_contents($url);
  if ($json === false) {
    $error = "曲の情報を読み込めませんでした。少し待ってから、もう一度試してください";
  }
}

$tracks = [];
if ($error == "") {
  $itunes = json_decode($json, true);

  // ④ どのアーティストの曲にするかを決める
  // 日本の iTunes では「Taylor Swift」が「テイラー・スウィフト」になるなど
  // 入力した名前と iTunes の名前がちがうことがある
  // なので検索結果に一番多く出てくるアーティスト(artistId)をそのアーティストとする
  $ids = [];
  foreach ($itunes["results"] as $track) {
    $ids[] = $track["artistId"];
  }
  $main_id = 0;
  if (count($ids) > 0) {
    // array_count_values は「どの値が何回出てきたか」を数える
    $counts = array_count_values($ids);
    // arsort は回数の多い順に並べかえる / array_key_first は先頭のキー(一番多い artistId)を取り出す
    arsort($counts);
    $main_id = array_key_first($counts);
  }

  // ⑤ 使える曲だけを集める
  // そのアーティストの曲で、試聴URLと曲の長さがあるものだけにする
  // $rank は iTunes の検索結果の順位(人気順なので後ろほどレア)
  foreach ($itunes["results"] as $i => $track) {
    if ($track["artistId"] != $main_id) {
      continue;
    }
    if (!isset($track["previewUrl"]) || !isset($track["trackTimeMillis"])) {
      continue;
    }
    // 画面と保存には iTunes での正式な名前を使う(例:藤井 風)
    $artist = $track["artistName"];
    $rank = $i + 1;
    $tracks[] = [
      "song" => $track["trackName"],
      "artist" => $track["artistName"],
      "minutes" => $track["trackTimeMillis"] / 60000,  // ミリ秒を分に直す
      "preview" => $track["previewUrl"],
      "artwork" => $track["artworkUrl100"],
      // 1〜10位は★1つ、11〜20位は★2つ … 41位以下は★5つ
      "rarity" => min(5, (int)ceil($rank / 10)),
    ];
  }

  if (count($tracks) == 0) {
    $error = "「" . $artist_input . "」の曲が見つかりませんでした。別のアーティスト名で試してください";
  }
}

// ⑥ OpenRouteService で現在地から歩いて戻ってこられる道を3本もらう
// round_trip は「出発地点に戻ってくる道」を作る設定
// length:道の長さ(m) / points:道を作るときに使う中継地点の数 / seed:この数を変えると違う道になる
// キーがないときはここを飛ばして、下の ⑦ の予備の道案内を使う
$routes = [];
if ($error == "" && $ors_key != "") {
  $url = "https://api.openrouteservice.org/v2/directions/foot-walking/geojson";
  for ($seed = 0; $seed < 3; $seed++) {
    // 送る中身(JSON)
    // 座標は [経度, 緯度] の順で書く決まり
    $body = json_encode([
      "coordinates" => [[(float)$lng, (float)$lat]],
      "options" => [
        "round_trip" => [
          "length" => round($km * 1000),
          "points" => 3,
          "seed" => $seed,
        ],
      ],
    ]);

    // POST で送るための設定
    // header:送る中身が JSON であることとキーを伝える
    // ignore_errors:エラーのときも中身を受け取る / timeout:15秒待っても返事がなければあきらめる
    $context = stream_context_create([
      "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/json\r\nAuthorization: " . $ors_key . "\r\n",
        "content" => $body,
        "ignore_errors" => true,
        "timeout" => 15,
      ],
    ]);
    $response = @file_get_contents($url, false, $context);

    // 道が返ってこなかったときはその1本を飛ばす
    $result = null;
    if ($response !== false) {
      $result = json_decode($response, true);
    }
    if (!isset($result["features"][0])) {
      continue;
    }
    $feature = $result["features"][0];

    // 道の形(点の並び)を地図用の [緯度, 経度] の順に並べかえる
    // round で小数5けた(約1m)にして送るデータを小さくする
    $points = [];
    foreach ($feature["geometry"]["coordinates"] as $c) {
      $points[] = [round($c[1], 5), round($c[0], 5)];
    }

    $routes[] = [
      "km" => $feature["properties"]["summary"]["distance"] / 1000,  // m を km に直す
      "points" => $points,
    ];
  }

}

// ⑦ 予備の道案内(FOSSGIS の OSRM)
// ORS のキーがないときや ORS から道が返ってこなかったときに使う
// キーなしで使えるが「一周する道」を自動で作る機能はないので
// 現在地を通る円の上に中継地点を2つ置き「現在地 → A → B → 現在地」の道を頼む
function loop_route($lat, $lng, $km, $seed) {
  // 道は曲がるので、円の長さは歩きたい距離より少し短くしておく(1.3 で割る)
  $radius = $km / 1.3 / (2 * M_PI);   // 円の半径(km)
  // seed ごとに円の中心の向きを 0度・120度・240度 にずらして違う道にする
  $angle = deg2rad(120 * $seed);

  // km を緯度・経度の差に直す(緯度1度は約111km / 経度1度は緯度によって短くなる)
  $lat_km = 111;
  $lng_km = 111 * cos(deg2rad($lat));

  // 円の中心
  $center_lat = $lat + $radius * sin($angle) / $lat_km;
  $center_lng = $lng + $radius * cos($angle) / $lng_km;

  // 円の上の中継地点 A と B(現在地から見て円を3等分する位置)
  $points = [[$lng, $lat]];
  foreach ([120, 240] as $step) {
    $a = $angle + M_PI + deg2rad($step);
    $points[] = [$center_lng + $radius * cos($a) / $lng_km, $center_lat + $radius * sin($a) / $lat_km];
  }
  $points[] = [$lng, $lat];

  // URL に「経度,緯度;経度,緯度;…」の形で地点を並べる
  $list = [];
  foreach ($points as $p) {
    $list[] = round($p[0], 6) . "," . round($p[1], 6);
  }
  // overview=full:道の形を細かく / geometries=geojson:点の並びで返してもらう
  $url = "https://routing.openstreetmap.de/routed-foot/route/v1/driving/" . implode(";", $list) . "?overview=full&geometries=geojson";

  // user_agent はどのアプリからの問い合わせかを伝える名前(この道案内の使い方の決まり)
  $context = stream_context_create(["http" => ["user_agent" => "SoundWalk (G's Academy assignment)", "timeout" => 15]]);
  $response = @file_get_contents($url, false, $context);
  if ($response === false) {
    return null;
  }
  $result = json_decode($response, true);
  if (!isset($result["routes"][0])) {
    return null;
  }

  // 道の形を地図用の [緯度, 経度] の順に並べかえる
  $line = [];
  foreach ($result["routes"][0]["geometry"]["coordinates"] as $c) {
    $line[] = [round($c[1], 5), round($c[0], 5)];
  }
  return [
    "km" => $result["routes"][0]["distance"] / 1000,
    "points" => $line,
  ];
}

if ($error == "" && count($routes) == 0) {
  for ($seed = 0; $seed < 3; $seed++) {
    $route = loop_route((float)$lat, (float)$lng, $km, $seed);
    // 歩きたい距離と15%以上ずれたら、円の大きさを直してもう1回だけ頼む
    if ($route != null && abs($route["km"] - $km) > $km * 0.15) {
      $retry = loop_route((float)$lat, (float)$lng, $km * $km / $route["km"], $seed);
      if ($retry != null) {
        $route = $retry;
      }
    }
    if ($route != null) {
      $routes[] = $route;
    }
  }
}

if ($error == "" && count($routes) == 0) {
  $error = "道を見つけられませんでした。少し待ってから、もう一度試してください";
}

// ⑧ 道の区間ごとに曲を並べる関数
// 曲の長さ(分)× 歩く速さで、1曲のあいだに何km進むかを出す
// 歩く距離に届くまで曲を足していく
// function は何度も使う処理に名前を付けておく書き方(道3本それぞれで使う)
function make_plan($tracks, $km, $speed) {
  $plan = [];
  $start_km = 0;
  $n = 0;
  while ($start_km < $km) {
    // 曲が足りないときは最初の曲に戻ってくり返す(% は割り算の余り)
    $track = $tracks[$n % count($tracks)];
    $end_km = $start_km + $track["minutes"] / 60 * $speed;
    // 最後の曲はゴールの距離で止める
    if ($end_km > $km) {
      $end_km = $km;
    }
    $plan[] = [
      "song" => $track["song"],
      "artist" => $track["artist"],
      "start_km" => round($start_km, 2),
      "end_km" => round($end_km, 2),
      "preview" => $track["preview"],
      "artwork" => $track["artwork"],
      "rarity" => $track["rarity"],
    ];
    $start_km = $end_km;
    $n++;
  }
  return $plan;
}

// ⑨ 道1本ずつに、距離・時間・カロリー・曲のプランを用意する
// 道によって実際の距離が少しちがうので、それぞれの距離で計算し直す
if ($error == "") {
  // shuffle は配列の順番をばらばらにする(毎回ちがう曲順になる)
  shuffle($tracks);

  foreach ($routes as $i => $route) {
    $routes[$i]["minutes"] = $route["km"] / $speed * 60;
    // 体重があるときだけカロリーを計算する(ないときは0)
    $routes[$i]["kcal"] = 0;
    if ($weight != "") {
      $routes[$i]["kcal"] = 1.05 * $mets * ($route["km"] / $speed) * (float)$weight;
    }
    $routes[$i]["plan"] = make_plan($tracks, $route["km"], $speed);
  }
}

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <!-- 文字コードを UTF-8 にする(日本語が文字化けしないように) -->
    <meta charset="UTF-8">
    <!-- スマホで見たときに画面の幅に合わせて表示する -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 地図を表示する Leaflet の見た目 -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <link rel="stylesheet" href="css/style.css">
    <!-- ブラウザのタブに出る名前 -->
    <title>散歩プラン | Sound Walk</title>
</head>
<body>
    <main>
        <p class="app-name">Sound Walk</p>
        <h1>今日の散歩プラン</h1>

        <?php if ($error != "") { ?>
            <!-- うまくいかなかったときはメッセージと戻るボタンだけを出す -->
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php } else { ?>

            <!-- 道を選ぶ -->
            <!-- 地図は下の JavaScript で描く -->
            <h2>道を選ぶ</h2>
            <div id="map" class="map"></div>

            <!-- コースの切りかえタブ -->
            <!-- form="to-summary" を付けると、離れた場所にあるフォーム(下の「歩き終わった」)の入力欄として送られる -->
            <div class="tabs">
                <?php foreach ($routes as $i => $route) { ?>
                    <input type="radio" name="route" id="route-<?php echo $i; ?>" value="<?php echo $i; ?>" form="to-summary" <?php if ($i == 0) { echo "checked"; } ?>>
                    <label for="route-<?php echo $i; ?>">コース<?php echo $i + 1; ?></label>
                <?php } ?>
            </div>

            <!-- コースごとの内容 -->
            <!-- 選んでいるコース以外は hidden で隠す(下の JavaScript で切りかえる) -->
            <?php foreach ($routes as $i => $route) { ?>
                <section class="route" data-route="<?php echo $i; ?>" <?php if ($i != 0) { echo "hidden"; } ?>>
                    <!-- プランの概要(濃いカードで距離を大きく見せる) -->
                    <div class="hero">
                        <p class="label"><?php echo htmlspecialchars($place); ?> から</p>
                        <div>
                            <p class="big"><?php echo round($route["km"], 1); ?><small>km</small></p>
                            <p class="caption">
                                約<?php echo round($route["minutes"]); ?>分
                                <?php if ($route["kcal"] > 0) { ?>
                                    ・約<?php echo round($route["kcal"]); ?>kcal
                                <?php } ?>
                                ・<?php echo count($route["plan"]); ?>曲
                            </p>
                        </div>
                    </div>

                    <!-- 区間ごとの曲 -->
                    <!-- iTunes から来た文字も外から来た文字なので htmlspecialchars を通す -->
                    <h2><?php echo htmlspecialchars($artist); ?> の曲が流れます</h2>
                    <ol class="list">
                        <?php foreach ($route["plan"] as $item) { ?>
                            <li>
                                <img src="<?php echo htmlspecialchars($item["artwork"]); ?>" alt="">
                                <div class="body">
                                    <p class="title"><?php echo htmlspecialchars($item["song"]); ?></p>
                                    <p class="meta">
                                        <?php echo $item["start_km"]; ?>〜<?php echo $item["end_km"]; ?>km
                                        <!-- レア度:★の数 + 残りを薄い★で出す(★★☆☆☆ のような見た目) -->
                                        <span class="rate"><?php echo str_repeat("★", $item["rarity"]); ?><span class="off"><?php echo str_repeat("★", 5 - $item["rarity"]); ?></span></span>
                                    </p>
                                </div>
                                <!-- 30秒の試聴 -->
                                <!-- audio は画面に出さずに丸いボタンで再生と停止をする(下の JavaScript) -->
                                <!-- preload="none" は再生ボタンを押すまで音を読み込まない -->
                                <!-- type="button" はフォームを送信しない普通のボタン -->
                                <!-- aria-label は読み上げソフトに伝えるボタンの名前 -->
                                <button type="button" class="play" aria-label="試聴">▶</button>
                                <audio preload="none" src="<?php echo htmlspecialchars($item["preview"]); ?>"></audio>
                            </li>
                        <?php } ?>
                    </ol>
                </section>
            <?php } ?>
        <?php } ?>

        <div class="button-row">
            <!-- 「条件を変える」:入力した値を hidden で start.php に送り返す -->
            <!-- start.php はその値を入力欄に入れておくので入力が残ったまま戻れる -->
            <form action="start.php" method="post">
                <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
                <input type="hidden" name="lat" value="<?php echo htmlspecialchars($lat); ?>">
                <input type="hidden" name="lng" value="<?php echo htmlspecialchars($lng); ?>">
                <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode); ?>">
                <input type="hidden" name="km" value="<?php echo htmlspecialchars($km_input); ?>">
                <input type="hidden" name="kcal" value="<?php echo htmlspecialchars($kcal_input); ?>">
                <input type="hidden" name="weight" value="<?php echo htmlspecialchars($weight); ?>">
                <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist_input); ?>">
                <button type="submit" class="button-sub">条件を変える</button>
            </form>

            <?php if ($error == "") { ?>
                <!-- 歩き終わったらまとめ画面へ -->
                <!-- 3本分のデータを全部送り、まとめ画面で選んだコース(route)の分だけを使う -->
                <!-- name="kms[0]" のように書くと PHP では $_POST["kms"][0] で受け取れる -->
                <form action="summary.php" method="post" id="to-summary">
                    <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
                    <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist); ?>">
                    <?php foreach ($routes as $i => $route) { ?>
                        <input type="hidden" name="kms[<?php echo $i; ?>]" value="<?php echo round($route["km"], 2); ?>">
                        <input type="hidden" name="kcals[<?php echo $i; ?>]" value="<?php echo round($route["kcal"]); ?>">
                        <input type="hidden" name="plans[<?php echo $i; ?>]" value="<?php echo htmlspecialchars(json_encode($route["plan"], JSON_UNESCAPED_UNICODE)); ?>">
                        <input type="hidden" name="routes[<?php echo $i; ?>]" value="<?php echo htmlspecialchars(json_encode($route["points"])); ?>">
                    <?php } ?>
                    <button type="submit">歩き終わった</button>
                </form>
            <?php } ?>
        </div>
    </main>

    <?php if ($error == "") { ?>
        <!-- 地図を表示する Leaflet の本体 -->
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            // ===== 地図 =====
            // PHP で作った道の点の並びを JavaScript に渡す
            // json_encode で PHP の配列を JavaScript で読める形にする
            const routes = <?php echo json_encode(array_column($routes, "points")); ?>;

            // 地図を作る(id="map" の div の中に描かれる)
            const map = L.map("map");
            // 地図の画像は OpenStreetMap のものを使う(attribution は地図の出どころの表示)
            L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
                maxZoom: 19,
                attribution: "&copy; OpenStreetMap",
            }).addTo(map);

            // 3本の道を線で描く(最初は全部薄いグレー)
            const lines = routes.map((points) =>
                L.polyline(points, { color: "#c7c7cc", weight: 4 }).addTo(map)
            );

            // 出発地点に白い丸を置く
            L.circleMarker(routes[0][0], {
                radius: 7, color: "#121214", weight: 3, fillColor: "#ffffff", fillOpacity: 1,
            }).addTo(map);

            // n 番目のコースを選んだときの見た目にする
            function showRoute(n) {
                // 選んだ道が地図にちょうど収まるように拡大・縮小する
                // 地図の表示位置が決まる前に線の色を変えるとエラーになるので先にする
                map.fitBounds(lines[n].getBounds(), { padding: [24, 24] });
                lines.forEach((line, i) => {
                    if (i == n) {
                        // 選んだ道は黒く太くして一番上に出す
                        line.setStyle({ color: "#121214", weight: 5 });
                        line.bringToFront();
                    } else {
                        line.setStyle({ color: "#c7c7cc", weight: 4 });
                    }
                });
                // 選んだコースの内容だけを見せる
                document.querySelectorAll(".route").forEach((section) => {
                    section.hidden = section.dataset.route != n;
                });
                // コースを変えたら鳴っている曲を止める
                document.querySelectorAll("audio").forEach((audio) => audio.pause());
            }

            // タブを押したらそのコースを表示する
            document.querySelectorAll('input[name="route"]').forEach((radio) => {
                radio.addEventListener("change", () => showRoute(Number(radio.value)));
            });
            showRoute(0);

            // ===== 試聴ボタン =====
            // 押すとその曲を再生し、ほかの曲は止める
            // もう一度押すと止める
            document.querySelectorAll(".play").forEach((button) => {
                // ボタンのすぐ後ろにある audio がその曲の音
                const audio = button.nextElementSibling;

                button.addEventListener("click", () => {
                    if (audio.paused) {
                        // ほかに鳴っている曲を止める
                        document.querySelectorAll("audio").forEach((other) => other.pause());
                        audio.play();
                    } else {
                        audio.pause();
                    }
                });

                // 再生中は ❚❚ で黒いボタン、止まったら ▶ で薄いグレーのボタンにする
                // classList.add / remove はクラスを付けたり外したりする
                audio.addEventListener("play", () => {
                    button.textContent = "❚❚";
                    button.classList.add("is-playing");
                });
                const stop = () => {
                    button.textContent = "▶";
                    button.classList.remove("is-playing");
                };
                audio.addEventListener("pause", stop);
                audio.addEventListener("ended", stop);
            });
        </script>
    <?php } ?>
</body>
</html>
