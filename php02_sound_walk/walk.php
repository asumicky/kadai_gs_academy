<?php

// ① plan.php から届いた値を受け取る
// plan.php からは道3本分のデータが届くので、選んだコースの番号(route)の分だけを使う
// (int) は数字にする書き方 / ?? は「届いていなければ右を使う」という意味
$i = (int)($_POST["route"] ?? 0);
$place = $_POST["place"] ?? "";
$artist = $_POST["artist"] ?? "";
$km = (float)($_POST["kms"][$i] ?? 0);
$kcal = (int)($_POST["kcals"][$i] ?? 0);
$plan_json = $_POST["plans"][$i] ?? "[]";
$route_json = $_POST["routes"][$i] ?? "[]";

// ② JSON の文字列を配列に戻す
// 正しく戻せなかったときは空の配列にする
$plan = json_decode($plan_json, true);
if (!is_array($plan)) {
  $plan = [];
}
$points = json_decode($route_json, true);
if (!is_array($points)) {
  $points = [];
}

// プランがないとき(このページを直接開いたときなど)は準備の画面に戻す
if (count($plan) == 0 || count($points) == 0) {
  header("Location: start.php");
  exit();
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
    <title>散歩中 | Sound Walk</title>
</head>
<body>
    <!-- 下のプレイヤーと重ならないように下の余白を広くとる(class="walking") -->
    <main class="walking">
        <p class="app-name">Sound Walk</p>
        <!-- 散歩中であることがひと目でわかるように、点滅する丸を付ける -->
        <h1 class="live"><span class="dot"></span>散歩中</h1>

        <!-- 経過時間と歩いた距離(下の JavaScript で数字を変える) -->
        <div class="stats">
            <div>
                <p class="stat-num" id="elapsed">0:00</p>
                <p class="stat-label">経過時間</p>
            </div>
            <div>
                <p class="stat-num"><span id="walked">0.0</span><small> / <?php echo round($km, 1); ?>km</small></p>
                <p class="stat-label">歩いた距離</p>
            </div>
        </div>
        <!-- 歩いた距離の割合を横の棒で見せる -->
        <div class="bar"><div class="bar-fill" id="bar"></div></div>

        <!-- 道案内の地図 -->
        <!-- 道全体はグレー、今流れている曲の区間は黒で描く(下の JavaScript) -->
        <div id="map" class="map map-tall"></div>
        <!-- 現在地がわからないときのお知らせ(ふだんは隠しておく) -->
        <p class="progress" id="progress" hidden>現在地がわからないので、曲は自分で切りかえてください</p>

        <!-- 流れる曲の一覧 -->
        <!-- 押すとその曲から流す -->
        <h2>流れる曲</h2>
        <ol class="list queue">
            <?php foreach ($plan as $n => $item) { ?>
                <li data-index="<?php echo $n; ?>">
                    <img src="<?php echo htmlspecialchars($item["artwork"]); ?>" alt="">
                    <div class="body">
                        <p class="title"><?php echo htmlspecialchars($item["song"]); ?></p>
                        <p class="meta"><?php echo $item["start_km"]; ?>〜<?php echo $item["end_km"]; ?>km</p>
                    </div>
                </li>
            <?php } ?>
        </ol>

        <!-- 歩き終わったらまとめ画面へ -->
        <!-- 選んだコースの分だけを hidden で送る -->
        <!-- ふだんは「途中で終える」の小さなリンクだけを見せる -->
        <!-- ゴールが近づくと、プレイヤーの上の「歩き終わった」ボタンからも送れる(form="finish-form") -->
        <form action="summary.php" method="post" id="finish-form">
            <input type="hidden" name="place" value="<?php echo htmlspecialchars($place); ?>">
            <input type="hidden" name="artist" value="<?php echo htmlspecialchars($artist); ?>">
            <input type="hidden" name="km" value="<?php echo $km; ?>">
            <input type="hidden" name="kcal" value="<?php echo $kcal; ?>">
            <input type="hidden" name="plan" value="<?php echo htmlspecialchars($plan_json); ?>">
            <input type="hidden" name="route" value="<?php echo htmlspecialchars($route_json); ?>">
            <button type="submit" class="quit">途中で終える</button>
        </form>
    </main>

    <!-- 「散歩をはじめる」ボタン -->
    <!-- スマホは押さないと音を流せないので、このボタンを押したときに曲を流し始める -->
    <!-- 最初から出しておき(is-shown)、押したら隠す -->
    <div class="start-bar is-shown" id="start-bar">
        <p>出発地点に着いたら押してください</p>
        <button type="button" id="start">散歩をはじめる</button>
    </div>

    <!-- ゴールが近づいたら下から出てくる「歩き終わった」ボタン -->
    <!-- 最初は隠しておき、JavaScript で is-shown クラスを付けると出てくる -->
    <div class="finish-bar" id="finish-bar">
        <p>もうすぐゴールです</p>
        <button type="submit" form="finish-form">歩き終わった</button>
    </div>

    <!-- 画面の下に固定するプレイヤー -->
    <div class="player">
        <img id="player-art" src="" alt="">
        <div class="player-body">
            <p class="player-title" id="player-title"></p>
            <p class="player-meta" id="player-meta"></p>
        </div>
        <!-- 前の曲・再生/停止・次の曲 -->
        <!-- 記号は svg(線で描いた小さな絵)で作る -->
        <button type="button" class="ctrl" id="prev" aria-label="前の曲">
            <svg viewBox="0 0 24 24" width="22" height="22"><path d="M6 5h2v14H6zM20 5v14L9 12z" fill="currentColor"/></svg>
        </button>
        <button type="button" class="ctrl ctrl-play" id="toggle" aria-label="再生">
            <svg viewBox="0 0 24 24" width="22" height="22" id="icon-play"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
            <svg viewBox="0 0 24 24" width="22" height="22" id="icon-pause" class="is-hidden"><path d="M7 5h4v14H7zM13 5h4v14h-4z" fill="currentColor"/></svg>
        </button>
        <button type="button" class="ctrl" id="next" aria-label="次の曲">
            <svg viewBox="0 0 24 24" width="22" height="22"><path d="M16 5h2v14h-2zM4 5v14l11-7z" fill="currentColor"/></svg>
        </button>
    </div>
    <!-- 曲を鳴らす audio(画面には出さない) -->
    <audio id="audio"></audio>

    <!-- 地図を表示する Leaflet の本体 -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // PHP のプランと道の点の並びを JavaScript に渡す
        const plan = <?php echo json_encode($plan, JSON_UNESCAPED_UNICODE); ?>;
        const points = <?php echo json_encode($points); ?>;
        const totalKm = <?php echo json_encode($km); ?>;

        // ===== 道の距離を数える =====
        // 2つの地点の間の距離(km)を緯度と経度から計算する(地球を球として計算する式)
        function distance(a, b) {
            const r = 6371;  // 地球の半径(km)
            const toRad = (d) => d * Math.PI / 180;
            const dLat = toRad(b[0] - a[0]);
            const dLng = toRad(b[1] - a[1]);
            const h = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(a[0])) * Math.cos(toRad(b[0])) * Math.sin(dLng / 2) ** 2;
            return 2 * r * Math.asin(Math.sqrt(h));
        }

        // 出発地点から各点までの距離を順番にためておく(例:[0, 0.02, 0.05, …])
        const cum = [0];
        for (let k = 1; k < points.length; k++) {
            cum.push(cum[k - 1] + distance(points[k - 1], points[k]));
        }
        // 計算した道の長さとプランの距離が少しちがうので、プランの距離に合わせて縮める
        const scale = totalKm / cum[cum.length - 1];
        for (let k = 0; k < cum.length; k++) {
            cum[k] = cum[k] * scale;
        }

        // ===== 地図 =====
        const map = L.map("map");
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap",
        }).addTo(map);

        // 道全体をグレーで描いて、地図に収める
        // 地図も白黒なので、薄すぎると見えなくなる。少し濃いグレーにして少し透かす
        const routeLine = L.polyline(points, { color: "#8e8e93", weight: 5, opacity: 0.8 }).addTo(map);
        map.fitBounds(routeLine.getBounds(), { padding: [24, 24] });
        // 今流れている曲の区間(あとで中身を入れる)
        const sectionLine = L.polyline([], { color: "#121214", weight: 6 }).addTo(map);
        // 出発地点
        L.circleMarker(points[0], {
            radius: 7, color: "#121214", weight: 3, fillColor: "#ffffff", fillOpacity: 1,
        }).addTo(map);
        // 今いる場所(位置がわかったら表示する)
        const me = L.circleMarker(points[0], {
            radius: 8, color: "#ffffff", weight: 3, fillColor: "#121214", fillOpacity: 1,
        });

        // ===== プレイヤー =====
        const audio = document.querySelector("#audio");
        const toggle = document.querySelector("#toggle");  // 再生/停止ボタン
        const queue = document.querySelectorAll(".queue li");
        let current = 0;  // 今の曲の番号

        // n 番目の曲にする(play が true ならすぐ流す)
        function setTrack(n, play) {
            current = n;
            const item = plan[n];
            audio.src = item.preview;
            document.querySelector("#player-art").src = item.artwork;
            document.querySelector("#player-title").textContent = item.song;
            document.querySelector("#player-meta").textContent = item.start_km + "〜" + item.end_km + "km";

            // 一覧の今の曲に印を付ける
            queue.forEach((li) => li.classList.toggle("is-current", Number(li.dataset.index) == n));

            // 地図で今の曲の区間を黒くする
            const part = points.filter((p, k) => cum[k] >= item.start_km && cum[k] <= item.end_km);
            sectionLine.setLatLngs(part);

            if (play) {
                audio.play();
            }
            checkGoal();
        }

        // ===== 画面を消さないようにする(Wake Lock) =====
        let wakeLock = null;  // お願いした結果を入れておく箱
        let walking = false;  // 歩き始めたか(「散歩をはじめる」か ▶ を押したら true)

        // 画面を消さないようにお願いする
        async function keepScreenOn() {
            // 使えないブラウザでは何もしない
            if (!( "wakeLock" in navigator && "request" in navigator.wakeLock  )) {
                return;
            }
            try {
                wakeLock = await navigator.wakeLock.request("screen");
            } catch (e) {
                console.log(e);
            }
        }

        // ===== ゴールが近いかを調べて「歩き終わった」ボタンを出す =====
        // 次のどちらかでゴールが近いとする
        // ・最後の曲になった(現在地がわからない人のため)
        // ・現在地から見て、ゴールまでの残りが 300m 以下になった
        let walked = 0;  // 歩いた距離(km)
        function checkGoal() {
            const lastSong = current == plan.length - 1;
            const nearGoal = totalKm - walked <= 0.3;
            if (lastSong || nearGoal) {
                document.querySelector("#finish-bar").classList.add("is-shown");
            }
        }

        // ===== 散歩をはじめる =====
        // 歩き始めたときにすることをまとめた関数
        // 2回目からは何もしない(経過時間が0に戻らないように)
        function startWalk() {
            if (walking) {
                return;
            }
            walking = true;
            startTime = Date.now();   // 経過時間をここから数える
            keepScreenOn();           // 画面を消さないようにする
            document.querySelector("#start-bar").classList.remove("is-shown");
        }

        // 「散歩をはじめる」を押したら、曲を流して歩き始める
        document.querySelector("#start").addEventListener("click", () => {
            audio.play();
            startWalk();
        });

        // 再生と停止
        // 「散歩をはじめる」を押さずに ▶ を押した人も、歩き始めたことにする
        toggle.addEventListener("click", () => {
            if (audio.paused) {
                audio.play();
                startWalk();
            } else {
                audio.pause();
            }
        });

        // ほかのアプリから戻ってきたら、もう一度お願いする
        // (ほかのアプリに行ったり画面を消したりすると、自動で解除されるため)
        document.addEventListener("visibilitychange", () => {
            if (document.visibilityState == "visible" && walking) {
                keepScreenOn();
            }
        });

        // 前の曲・次の曲(最初と最後で止まる)
        document.querySelector("#prev").addEventListener("click", () => {
            if (current > 0) {
                setTrack(current - 1, true);
            }
        });
        document.querySelector("#next").addEventListener("click", () => {
            if (current < plan.length - 1) {
                setTrack(current + 1, true);
            }
        });
        // 一覧の曲を押したらその曲を流す
        queue.forEach((li) => {
            li.addEventListener("click", () => setTrack(Number(li.dataset.index), true));
        });
        // 曲が終わったら次の曲へ
        // 位置がとれているときは loop で同じ曲をくり返すので、ここには来ない(位置がわからない人だけ)
        audio.addEventListener("ended", () => {
            if (current < plan.length - 1) {
                setTrack(current + 1, true);
            }
        });
        // 再生中は ❚❚、止まっているときは ▶ の絵にする
        // svg には hidden が効かないので、表示しない方に「is-hidden」というクラスを付ける
        // classList.toggle(クラス名, true なら付ける / false なら外す)
        function showPlaying(playing) {
            document.querySelector("#icon-play").classList.toggle("is-hidden", playing);
            document.querySelector("#icon-pause").classList.toggle("is-hidden", !playing);
            toggle.setAttribute("aria-label", playing ? "一時停止" : "再生");
        }
        audio.addEventListener("play", () => showPlaying(true));
        audio.addEventListener("pause", () => showPlaying(false));

        // 最初の曲を用意しておく
        // スマホのブラウザは、押されていないのに音を流すことができないので、「散歩をはじめる」で流し始める
        setTrack(0, false);

        // ===== 経過時間 =====
        // 「散歩をはじめる」を押した時刻から何分何秒たったかを1秒ごとに表示する
        // setInterval(処理, 1000) は1000ミリ秒(1秒)ごとに処理をくり返す
        let startTime = null;  // 歩き始めた時刻(はじめるまでは null = まだない)
        setInterval(() => {
            // はじめる前は 0:00 のまま
            if (startTime == null) {
                return;
            }
            const sec = Math.floor((Date.now() - startTime) / 1000);
            const min = Math.floor(sec / 60);
            // padStart(2, "0") は1けたのときに前に0を付ける(5 → 05)
            document.querySelector("#elapsed").textContent = min + ":" + String(sec % 60).padStart(2, "0");
        }, 1000);

        // ===== 今いる場所を追いかける =====
        // watchPosition は位置が変わるたびに中の処理を動かす
        // 道の上で今どこまで来たかを調べて、その区間の曲に切りかえる
        let progress = 0;  // 道の何番目の点まで来たか
        if (navigator.geolocation) {
            navigator.geolocation.watchPosition((position) => {
                const here = [position.coords.latitude, position.coords.longitude];
                me.setLatLng(here).addTo(map);

                // 試聴は30秒で終わるが、区間はフルの曲の長さで作っている
                // 区間を出るまで同じ曲をくり返す(loop)。区間が変わったら下の setTrack で次の曲になる
                audio.loop = true;

                // 今いる点から先 500m の中で、一番近い道の点を探す
                // 一周する道なので、ゴールの点とスタートの点を取りちがえないように先だけを見る
                let best = progress;
                let bestDist = Infinity;
                for (let k = progress; k < points.length && cum[k] <= cum[progress] + 0.5; k++) {
                    const d = distance(here, points[k]);
                    if (d < bestDist) {
                        bestDist = d;
                        best = k;
                    }
                }
                // 道から60m以内にいるときだけ進んだことにする
                if (bestDist < 0.06) {
                    progress = best;
                }

                walked = cum[progress];
                document.querySelector("#walked").textContent = walked.toFixed(1);
                // 棒の長さ = 歩いた距離 ÷ 全体の距離(%)
                document.querySelector("#bar").style.width = Math.min(100, walked / totalKm * 100) + "%";

                // 今の場所の区間の曲を探す
                // findIndex は条件に合う最初の番号を返す
                const n = plan.findIndex((item) => walked >= item.start_km && walked < item.end_km);
                // 区間が変わったら曲を切りかえる(流していたときだけ続けて流す)
                if (n >= 0 && n != current) {
                    setTrack(n, !audio.paused);
                }
                checkGoal();
            }, () => {
                // 位置がわからないときは、曲の操作だけで使ってもらう
                document.querySelector("#progress").hidden = false;
                // くり返さず、30秒で次の曲へ進む(上の ended)
                audio.loop = false;
            }, { enableHighAccuracy: true });
        }
    </script>
</body>
</html>
