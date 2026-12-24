<?php
// 使える入場証(トークン)を返す関数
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
