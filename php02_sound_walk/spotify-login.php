<?php
//Spotify のログイン画面に移動
session_start();
include("config.php");

//なりすまし防止のためのランダムな文字列を作る
$state = bin2hex(random_bytes(16));
//作ったランダムな文字列をセッションに保存する
$_SESSION['spotify_auth_state'] = $state;

//Spotifyに送る値
$params = [
  "client_id" => $spotify_client_id,
  "response_type" => "code",
  "redirect_uri" => "https://gs-deploy-imo.sakura.ne.jp/php02_sound_walk/callback.php",
  //再生を操作する許可と、再生の状態(端末など)を見る許可だけをお願いする
  "scope" => "user-modify-playback-state user-read-playback-state",
  "state" => $state
];

//http_build_query は配列を [a=1&b=2] の形の文字にする
header("Location: https://accounts.spotify.com/authorize?" . http_build_query($params));
exit();