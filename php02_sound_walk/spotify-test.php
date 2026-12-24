<?php
// Spotify の端末を探して、曲を1曲流してみる試し用のページ

// セッションを使い始める(callback.php で入れたトークンを取り出すため)
session_start();
// Client ID と Secret を読む(トークンの取り直しに使う)
include("config.php");
// トークンを返す関数 get_spotify_token を読む
include("spotify-token.php");

// ===== トークンがあるか確かめる =====
// 使えるトークンをもらう。切れそうなときは、関数の中で自動で取り直す
$token = get_spotify_token($spotify_client_id, $spotify_client_secret);
// トークンがなければ、ログインページへのリンクだけを出して終わる
if($token == ""){
    echo '<a href="spotify-login.php">Spotifyにログインしてください</a>';
    exit();
}

// ===== Spotify の API を呼ぶ関数 =====
// 端末の一覧をとるときも曲を流すときも、同じ手順なので関数にまとめる
// $method:送り方("GET" は情報をもらう、"PUT" は操作をお願いする)
// $url:API の URL
// $token:ログインでもらったトークン
// $body:送る中身の配列(なければ null)
// 戻り値:[番号, 返ってきた JSON を配列にしたもの]
function spotify_api($method, $url, $token, $body = null){
    // cURL(PHP からほかのサーバーと通信する道具)を、この URL で準備する
    $ch = curl_init($url);
    // 送り方を GET や PUT に決める
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    // ヘッダー(通信に添える情報)にトークンを入れて、ログイン済みだと伝える
    // Bearer のあとには半角の空白が必要
    $headers = [
        "Authorization: Bearer " . $token];
    // 送る中身があるときだけ
    if($body != null){
        // 中身が JSON だと伝える
        $headers[] = "Content-Type: application/json";
        // 配列を JSON の文字にして、送る中身に入れる
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    // 用意したヘッダーを付ける
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    // 返事を画面に出さず、変数で受け取れるようにする
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // 実際に送って、返事を受け取る
    $res = curl_exec($ch);
    // 結果の番号を取り出す(200 や 204 は成功、401 はトークン切れなど)
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // 通信を終わる
    curl_close($ch);
    // 番号と、JSON を配列に戻したものを、2つまとめて返す
    return [$code, json_decode($res, true)];
}

// ===== 「この端末で流す」が押されたら、曲を流す =====
// 画面に出すメッセージ(まだ何もしていないので空)
$message = "";
// ページをふつうに開いたときは GET、ボタンを押したときは POST になる
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // フォームで選んだ端末の ID を受け取る
    $device_id = $_POST['device_id'] ?? '';
    // フォームに入力した曲の ID を受け取る
    $track_id = $_POST['track_id'] ?? '';
    // どの端末で流すかを URL の後ろに付ける(urlencode は URL に使える文字に変える)
    $url = "https://api.spotify.com/v1/me/player/play?device_id=" . urlencode($device_id);
    // 「この曲を流して」とお願いする
    // uris は流す曲の並び。spotify:track:曲のID の形で書く
    // 関数が返す2つの値を、$code と $data に分けて受け取る
    [$code, $data] = spotify_api("PUT", $url, $token, ["uris" => ["spotify:track:" . $track_id]]);
    // 204 は「成功したけど返す中身はない」という番号
    if($code == 204){
        $message = "曲を流せました";
    }else{
        // 失敗したときは、原因を探せるように番号も出す
        $message = "曲を流すのに失敗しました。(" . $code . ")";
    }
}

// ===== 端末の一覧を取得する =====
// 今 Spotify アプリが開いている端末(スマホやパソコン)をたずねる
[$code, $data] = spotify_api("GET", "https://api.spotify.com/v1/me/player/devices", $token);
// 返事の中から端末の並びを取り出す。なければ空の配列にする
$devices = $data['devices'] ?? [];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spotifytest</title>
</head>
<body>
    <!-- 曲を流せたかどうかのメッセージ(ボタンを押す前は空) -->
    <!-- htmlspecialchars は < や > をただの文字として表示する(安全のため) -->
    <p><?php echo htmlspecialchars($message); ?></p>
    <!-- 端末の一覧をとったときの番号(200 なら成功) -->
    <p>端末一覧を取った時の番号: <?php echo $code; ?></p>

    <!-- 端末が0台ならお知らせ、1台以上あれば選ぶフォームを出す -->
    <?php if(count($devices) == 0){ ?>
        <p>端末が見つかりませんでした。Spotifyのアプリを開いて、端末を探せる状態にしてください。</p>
    <?php }else{ ?>
        <!-- action を書いていないので、このページ自身に送る -->
        <form method="post">
      <!-- 端末の数だけ、選ぶボタン(ラジオボタン)をくり返し出す -->
      <?php foreach ($devices as $d) { ?>
        <label>
          <!-- 送られるのは value に入れた端末の ID。required は選ばないと送れない設定 -->
          <input type="radio" name="device_id" value="<?php echo htmlspecialchars($d["id"]); ?>" required>
          <!-- 端末の名前と種類(Smartphone など) -->
          <?php echo htmlspecialchars($d["name"]); ?>(<?php echo htmlspecialchars($d["type"]); ?>)
        </label><br>
      <?php } ?>
      <!-- 流したい曲の ID を入れる欄 -->
      <p>曲の ID:<input type="text" name="track_id" required></p>
      <!-- 押すと、上の「曲を流す」の処理が動く -->
      <button type="submit">この端末で流す</button>
    </form>
    <?php } ?>
</body>
</html>