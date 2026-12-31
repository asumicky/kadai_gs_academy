<?php
// Spotify にログインしているかを調べる(引換券 = リフレッシュトークンがあればログイン済み)
session_start();
$spotify_login = ($_SESSION["spotify_refresh"] ?? "") != "";

// 「条件を変える」で plan.php から戻ってきたときは前に入力した値が届く
// 初めて開いたときは何も届かないので ?? "" で空にする
// ?? は「左がなければ右を使う」という意味
$place = $_POST["place"] ?? "";
$lat = $_POST["lat"] ?? "";
$lng = $_POST["lng"] ?? "";
$mode = $_POST["mode"] ?? "km";
$km = $_POST["km"] ?? "";
$kcal = $_POST["kcal"] ?? "";
$weight = $_POST["weight"] ?? "";
$minutes = $_POST["minutes"] ?? "";
$artist = $_POST["artist"] ?? "";
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <!-- 文字コードを UTF-8 にする(日本語が文字化けしないように) -->
    <meta charset="UTF-8">
    <!-- スマホで見たときに画面の幅に合わせて表示する -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 見た目の設定(cssフォルダの style.css)を読み込む -->
    <link rel="stylesheet" href="css/style.css">
    <!-- ブラウザのタブに出る名前 -->
    <title>散歩の準備 | Sound Walk</title>
</head>
<body>
    <main>
        <h1>散歩の準備</h1>

        <!-- Spotify でフルの曲を流すためのログイン(ログインしなくても試聴で使える) -->
        <!-- ログインすると画面が移って入力が消えるので、入力欄より上に置く -->
        <div class="spotify-login">
            <?php if ($spotify_login) { ?>
                <p>Spotify にログイン中。曲をフルで流します</p>
                <!-- 連携をやめるボタン(トークンを消す) -->
                <form action="spotify-logout.php" method="post">
                    <button type="submit" class="spotify-button">連携を解除</button>
                </form>
            <?php } else { ?>
                <p>曲は30秒の試聴で流れます。Spotify Premium の登録済みの人は、フルで流せます</p>
                <a class="spotify-button" href="spotify-login.php">Spotify でログイン</a>
            <?php } ?>
        </div>

        <!-- 入力した内容を plan.php(散歩プランの画面)に送る -->
        <!-- value に前の値を入れておくと「条件を変える」で戻ったときに入力が残る -->
        <form action="plan.php" method="post">

            <!-- 出発地点 -->
            <label for="place">出発地点</label>
            <div class="with-button">
                <!-- placeholder は何も入力していないときに薄く出る例 -->
                <input type="text" name="place" id="place" placeholder="例:渋谷駅" value="<?php echo htmlspecialchars($place); ?>" required>
                <!-- 押すと今いる場所の地名を入れる(下の JavaScript) -->
                <!-- type="button" はフォームを送信しない普通のボタン -->
                <button type="button" class="locate" id="locate">現在地</button>
            </div>
            <p class="help" id="place-help">「現在地」を押すと、今いる場所から歩ける道を探します。名前は記録に残ります</p>
            <!-- 現在地の緯度と経度(画面には出さない) -->
            <!-- 段階2で道の候補を作るときに使う -->
            <input type="hidden" name="lat" id="lat" value="<?php echo htmlspecialchars($lat); ?>">
            <input type="hidden" name="lng" id="lng" value="<?php echo htmlspecialchars($lng); ?>">
            <!-- ブラウザで探した道(下の JavaScript で入れる / 画面には出さない) -->
            <input type="hidden" name="routes" id="routes" value="">

            <!-- 距離・カロリー・時間のどれで決めるかを選ぶタブ -->
            <!-- 中身は radio ボタンで name="mode" の値(km か kcal か time)が plan.php に届く -->
            <!-- checked は最初から選ばれている方 -->
            <!-- 距離は「カロリーでも時間でもないとき」に選ぶ(初めて開いたときも距離になる) -->
            <div class="tabs">
                <input type="radio" name="mode" id="mode-km" value="km" <?php if ($mode != "kcal" && $mode != "time") { echo "checked"; } ?>>
                <label for="mode-km">距離で決める</label>
                <input type="radio" name="mode" id="mode-kcal" value="kcal" <?php if ($mode == "kcal") { echo "checked"; } ?>>
                <label for="mode-kcal">カロリーで決める</label>
                <input type="radio" name="mode" id="mode-time" value="time" <?php if ($mode == "time") { echo "checked"; } ?>>
                <label for="mode-time">時間で決める</label>
            </div>

            <!-- 「距離で決める」を選んだときだけ出す欄 -->
            <div class="panel-km">
                <label for="km">歩きたい距離</label>
                <div class="with-unit">
                    <!-- type="number" は数字だけ入力できる欄(スマホでは数字のキーボードが出る) -->
                    <!-- min と max は入力できる一番小さい数と大きい数 -->
                    <!-- step="0.1" を付けると 1.5 のような小数も入力できる -->
                    <input type="number" name="km" id="km" min="0.5" max="20" step="0.1" placeholder="3" value="<?php echo htmlspecialchars($km); ?>">
                    <span>km</span>
                </div>
            </div>

            <!-- 「カロリーで決める」を選んだときだけ出す欄 -->
            <div class="panel-kcal">
                <label for="kcal">消費したいカロリー</label>
                <div class="with-unit">
                    <!-- カロリーは整数だけ(step="1") -->
                    <input type="number" name="kcal" id="kcal" min="10" max="2000" step="1" placeholder="150" value="<?php echo htmlspecialchars($kcal); ?>">
                    <span>kcal</span>
                </div>

                <label for="weight">体重</label>
                <div class="with-unit">
                    <input type="number" name="weight" id="weight" min="20" max="200" step="0.1" placeholder="50" value="<?php echo htmlspecialchars($weight); ?>">
                    <span>kg</span>
                </div>
                <!-- 体重はカロリーから距離を計算するのに使う -->
                <p class="help">同じカロリーでも、体重によって歩く距離が変わるため使います</p>
            </div>

            <!-- 「時間で決める」を選んだときだけ出す欄 -->
            <!-- 時間は plan.php で「分 ÷ 60 × 時速4km」の距離に直す -->
            <!-- min="10" は入力できる一番短い時間(10分) -->
            <!-- max="300" は入力できる一番長い時間(300分 = 5時間) -->
            <!-- 300分にしたのは、歩ける距離を20kmまでにしているから(時速4kmで5時間歩くと20km) -->
            <!-- step="5" は、矢印ボタンを押したときに5分ずつ増えたり減ったりする -->
            <div class="panel-time">
                <label for="minutes">歩きたい時間</label>
                <div class="with-unit">
                    <input type="number" name="minutes" id="minutes" min="10" max="300" step="5" placeholder="30" value="<?php echo htmlspecialchars($minutes); ?>">
                    <span>分</span>
                </div>
            </div>

            <label for="artist">聴きたいアーティスト</label>
            <input type="text" name="artist" id="artist" placeholder="例:YOASOBI" value="<?php echo htmlspecialchars($artist); ?>" required>

            <button type="submit" id="make-plan">散歩プランを作る</button>
        </form>

        <a class="sub-link" href="index.php">使い方に戻る</a>
    </main>

    <script>
        // 「現在地」ボタン
        // 1 ブラウザの位置情報で今いる場所の緯度と経度を調べる
        // 2 緯度と経度は hidden の欄に入れ 出発地点の欄には「現在地」と入れる
        // 位置はどこにも送らない(このページの中に入れるだけ)
        const locateButton = document.querySelector("#locate");
        const placeInput = document.querySelector("#place");
        const help = document.querySelector("#place-help");

        locateButton.addEventListener("click", () => {
            // 位置情報が使えないブラウザのとき
            if (!navigator.geolocation) {
                help.textContent = "このブラウザでは現在地を使えません。地名を入力してください";
                return;
            }

            help.textContent = "現在地を調べています…";

            // getCurrentPosition(うまくいったときの処理, 失敗したときの処理)
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    // 緯度と経度は hidden の欄に入れる(段階2で道を作るときに使う)
                    document.querySelector("#lat").value = position.coords.latitude;   // 緯度
                    document.querySelector("#lng").value = position.coords.longitude;  // 経度

                    // 出発地点の欄には「現在地」と入れる
                    // 地名を調べるには位置を外部のサービスに送る必要があるので、ここでは調べない
                    placeInput.value = "現在地";
                    help.textContent = "現在地を使います。名前は書きかえてもかまいません";
                },
                () => {
                    // 位置情報の使用を許可しなかったときなど
                    help.textContent = "現在地を取得できませんでした。地名を入力してください";
                }
            );
        });

        // ===== 「散歩プランを作る」を押したとき:歩ける道を3本探す =====
        // 道は FOSSGIS の OSRM(キー不要の道案内サービス)に頼む
        // さくらのサーバーからは OSRM につながらない(暗号化の方式が古いため)ので、ブラウザから直接頼む
        // 見つかった道を hidden の欄に入れてから plan.php に送る
        const form = document.querySelector("form");
        const makeButton = document.querySelector("#make-plan");
        let routesReady = false;   // 道を探し終わったら true

        // 入力から歩きたい距離(km)を出す(plan.php と同じ計算)
        // 消費kcal = 1.05 × 3.5METs × 時間 × 体重 / 時速4km
        function wantedKm() {
            if (document.querySelector("#mode-kcal").checked) {
                const kcal = Number(document.querySelector("#kcal").value);
                const weight = Number(document.querySelector("#weight").value);
                return kcal / (1.05 * 3.5 * weight) * 4;
            }
            // 時間で決めるときは「分 ÷ 60 × 時速4km」で距離にする(例:30分 → 2km)
            if (document.querySelector("#mode-time").checked) {
                const minutes = Number(document.querySelector("#minutes").value);
                return minutes / 60 * 4;
            }
            return Number(document.querySelector("#km").value);
        }

        // 現在地を通る円の上に中継地点を2つ置き「現在地 → A → B → 現在地」の道を1本頼む
        // seed で円の向きを 0度・120度・240度 にずらして、ちがう道にする
        async function loopRoute(lat, lng, km, seed) {
            // 道は曲がるので、円の長さは歩きたい距離より少し短くしておく(1.3 で割る)
            const radius = km / 1.3 / (2 * Math.PI);   // 円の半径(km)
            const angle = 120 * seed * Math.PI / 180;
            // km を緯度・経度の差に直す(緯度1度は約111km / 経度1度は緯度によって短くなる)
            const latKm = 111;
            const lngKm = 111 * Math.cos(lat * Math.PI / 180);
            // 円の中心
            const centerLat = lat + radius * Math.sin(angle) / latKm;
            const centerLng = lng + radius * Math.cos(angle) / lngKm;

            // 「経度,緯度」の並び(OSRM は経度が先)
            const list = [lng.toFixed(6) + "," + lat.toFixed(6)];
            for (const step of [120, 240]) {
                const a = angle + Math.PI + step * Math.PI / 180;
                list.push((centerLng + radius * Math.cos(a) / lngKm).toFixed(6) + "," + (centerLat + radius * Math.sin(a) / latKm).toFixed(6));
            }
            list.push(list[0]);

            const url = "https://routing.openstreetmap.de/routed-foot/route/v1/driving/" + list.join(";") + "?overview=full&geometries=geojson";
            try {
                // 15秒待っても返事がなければあきらめる
                const response = await fetch(url, { signal: AbortSignal.timeout(15000) });
                const result = await response.json();
                if (!result.routes || !result.routes[0]) {
                    return null;
                }
                // 道の形を地図用の [緯度, 経度] に並べかえ、小数5けた(約1m)にする
                const points = result.routes[0].geometry.coordinates.map((c) => [Number(c[1].toFixed(5)), Number(c[0].toFixed(5))]);
                return { km: result.routes[0].distance / 1000, points: points };
            } catch (e) {
                // つながらなかったときなど
                return null;
            }
        }

        form.addEventListener("submit", async (event) => {
            // 道を探し終わったあとは、そのまま送る
            if (routesReady) {
                return;
            }
            const lat = Number(document.querySelector("#lat").value);
            const lng = Number(document.querySelector("#lng").value);
            const km = wantedKm();
            // 現在地がない・距離がおかしいときは探さずに送る(plan.php がメッセージを出す)
            if (document.querySelector("#lat").value == "" || !(km > 0 && km <= 20)) {
                return;
            }

            // いったん送るのを止めて、道を探す
            event.preventDefault();
            makeButton.disabled = true;
            makeButton.textContent = "道を探しています…";

            const routes = [];
            for (let seed = 0; seed < 3; seed++) {
                let route = await loopRoute(lat, lng, km, seed);
                // 歩きたい距離と15%以上ずれたら、円の大きさを直してもう1回だけ頼む
                if (route && Math.abs(route.km - km) > km * 0.15) {
                    const retry = await loopRoute(lat, lng, km * km / route.km, seed);
                    if (retry) {
                        route = retry;
                    }
                }
                if (route) {
                    routes.push(route);
                }
            }

            // 見つかった道を hidden の欄に入れて送る
            // JSON.stringify は配列を文字列(JSON)にする
            document.querySelector("#routes").value = JSON.stringify(routes);
            routesReady = true;
            form.submit();
        });

        // ブラウザの「戻る」でこの画面に戻ったとき、ボタンを元に戻す
        window.addEventListener("pageshow", () => {
            routesReady = false;
            makeButton.disabled = false;
            makeButton.textContent = "散歩プランを作る";
        });
    </script>
</body>
</html>
