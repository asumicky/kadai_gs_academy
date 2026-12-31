<?php
//ログインの後にSpotifyから戻ってくるページ
session_start();
include("config.php");

//①stateの値が正しいかどうかを確かめる
//Spotifyに送ったstateの値と、戻ってきたときのstateの値が同じでなければ、なりすましの可能性があるので
//セッションに state がないとき(このページを直接開いたとき)も止める
$state = $_SESSION['spotify_auth_state'] ?? '';
if ($state === '' || ($_GET['state'] ?? '') !== $state) {
  echo "Spotifyから戻ってきたときのstateの値が正しくありません。なりすましの可能性があります。";
  exit();
}
//同意しないを押したときはcodeの代わりにerrorが届く
if (!isset($_GET["code"])) {
  echo "Spotifyのログインでエラーが発生しました。";
  echo '<br><a href="start.php">散歩の準備に戻る</a>';
  exit();
}

// ② code をトークンに取りかえる(cURL で POST)
$ch = curl_init("https://accounts.spotify.com/api/token");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
  "grant_type" => "authorization_code",
  "code" => $_GET["code"],
  "redirect_uri" => "https://gs-deploy-imo.sakura.ne.jp/php02_sound_walk/callback.php"
]));
//どのアプリからのお願いかを伝える
//Client ID と Secret を「:」でつないで base64 にし、Authorization のヘッダーで送る
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  "Authorization: Basic " . base64_encode($spotify_client_id . ":" . $spotify_client_secret),
  "Content-Type: application/x-www-form-urlencoded"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ③ 返ってきた JSON を配列にして、トークンをセッションに入れる
$data = json_decode($res, true);
if ($code != 200 || !isset($data["access_token"])) {
  //エラーの番号を出しておくと、うまくいかないときに原因を探しやすい
  echo "Spotifyのログインでエラーが発生しました。(" . $code . ")";
  echo '<br><a href="start.php">散歩の準備に戻る</a>';
  exit();
}
$_SESSION["spotify_token"] = $data["access_token"];
$_SESSION["spotify_refresh"] = $data["refresh_token"] ?? "";
//入場証(トークン)が切れる時刻(今の時刻 + 使える秒数)
$_SESSION["spotify_expires"] = time() + $data["expires_in"];
//使い終わった state は消す
unset($_SESSION["spotify_auth_state"]);
//ログインできたら、散歩の準備の画面に戻る
header("Location: start.php");
exit();
