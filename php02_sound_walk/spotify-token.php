<?php
// Spotify を使うページで共通の関数(トークンを返す関数・API を呼ぶ関数)
// ほかのページから include して使う(このページだけを開いても何も出ない)

// 入場証がまだ使えるならそのまま返し、切れそうなら引換券で取り直してから返す
// 戻り値:使える入場証。ログインが必要なときは空の文字 ""
function get_spotify_token($client_id, $client_secret) {
  // セッションから3つを取り出す。なければ空の文字や0にする
  $token = $_SESSION["spotify_token"] ?? "";      // 入場証
  $refresh = $_SESSION["spotify_refresh"] ?? "";  // 引換券
  $expires = $_SESSION["spotify_expires"] ?? 0;   // 入場証が切れる時刻

  // ① まだ使えるなら、そのまま返す
  // 使っている最中に切れないように、60秒の余裕をみる
  if ($token != "" && time() < $expires - 60) {
    return $token;
  }

  // 引換券がなければ取り直せないので、ログインしてもらう
  if ($refresh == "") {
    return "";
  }

  // ② 引換券を送って、新しい入場証をもらう(callback.php とほとんど同じ)
  $ch = curl_init("https://accounts.spotify.com/api/token");
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    "grant_type" => "refresh_token",  // 「引換券と引きかえます」という決まった文字
    "refresh_token" => $refresh       // 引換券の中身
  ]));
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Basic " . base64_encode($client_id . ":" . $client_secret),
    "Content-Type: application/x-www-form-urlencoded"
  ]);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  $res = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $data = json_decode($res, true);
  // もらえなかったら、ログインしてもらう
  if ($code != 200 || !isset($data["access_token"])) {
    return "";
  }

  // ③ 新しい入場証と、切れる時刻をセッションに入れかえる
  $_SESSION["spotify_token"] = $data["access_token"];
  $_SESSION["spotify_expires"] = time() + $data["expires_in"];
  // 新しい引換券は届かないこともある。届いたときだけ入れかえる
  if (isset($data["refresh_token"])) {
    $_SESSION["spotify_refresh"] = $data["refresh_token"];
  }
  return $data["access_token"];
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
    // 中身のない PUT は、長さ0の中身を付ける(付けないと「長さがわからない」と断られることがある)
    if($method == "PUT" && $body == null){
        curl_setopt($ch, CURLOPT_POSTFIELDS, "");
    }
    // 用意したヘッダーを付ける
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    // 返事を画面に出さず、変数で受け取れるようにする
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // 10秒たっても返事がなければあきらめる(画面が待ち続けないように)
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    // 実際に送って、返事を受け取る
    $res = curl_exec($ch);
    // 結果の番号を取り出す(200 や 204 は成功、401 はトークン切れなど)
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // 通信を終わる
    curl_close($ch);
    // 番号と、JSON を配列に戻したものを、2つまとめて返す
    return [$code, json_decode($res, true)];
}
