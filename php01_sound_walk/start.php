<?php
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
        <p class="app-name">Sound Walk</p>
        <h1>散歩の準備</h1>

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
            <p class="help" id="place-help">記録に残す名前です。「現在地」を押すと自動で入ります</p>
            <!-- 現在地の緯度と経度(画面には出さない) -->
            <!-- 段階2で道の候補を作るときに使う -->
            <input type="hidden" name="lat" id="lat" value="<?php echo htmlspecialchars($lat); ?>">
            <input type="hidden" name="lng" id="lng" value="<?php echo htmlspecialchars($lng); ?>">

            <!-- 距離で決めるかカロリーで決めるかを選ぶタブ -->
            <!-- 中身は radio ボタンで name="mode" の値(km か kcal)が plan.php に届く -->
            <!-- checked は最初から選ばれている方 -->
            <div class="tabs">
                <input type="radio" name="mode" id="mode-km" value="km" <?php if ($mode != "kcal") { echo "checked"; } ?>>
                <label for="mode-km">距離で決める</label>
                <input type="radio" name="mode" id="mode-kcal" value="kcal" <?php if ($mode == "kcal") { echo "checked"; } ?>>
                <label for="mode-kcal">カロリーで決める</label>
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

            <label for="artist">聴きたいアーティスト</label>
            <input type="text" name="artist" id="artist" placeholder="例:YOASOBI" value="<?php echo htmlspecialchars($artist); ?>" required>

            <button type="submit">散歩プランを作る</button>
        </form>

        <a class="sub-link" href="index.php">使い方に戻る</a>
    </main>

    <script>
        // 「現在地」ボタン
        // 1 ブラウザの位置情報で今いる場所の緯度と経度を調べる
        // 2 OpenStreetMap の Nominatim(無料の住所検索)で地名に変える
        // 3 出発地点の欄に地名を入れ 緯度と経度は hidden の欄に入れる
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
                async (position) => {
                    const lat = position.coords.latitude;   // 緯度
                    const lng = position.coords.longitude;  // 経度
                    document.querySelector("#lat").value = lat;
                    document.querySelector("#lng").value = lng;

                    try {
                        // 緯度と経度から地名を調べる(日本語で返してもらう)
                        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=16&accept-language=ja`;
                        const res = await fetch(url);
                        const data = await res.json();
                        const a = data.address || {};
                        // 市区町村と町の名前をつなげる(ないものは空にする)
                        const city = a.city || a.town || a.village || a.county || "";
                        const town = a.suburb || a.quarter || a.neighbourhood || "";
                        placeInput.value = (city + town) || "現在地";
                        help.textContent = "現在地を入れました。名前は書きかえてもかまいません";
                    } catch (e) {
                        // 地名がわからなかったときは「現在地」と入れる
                        placeInput.value = "現在地";
                        help.textContent = "地名がわからなかったので「現在地」と入れました。書きかえてもかまいません";
                    }
                },
                () => {
                    // 位置情報の使用を許可しなかったときなど
                    help.textContent = "現在地を取得できませんでした。地名を入力してください";
                }
            );
        });
    </script>
</body>
</html>
