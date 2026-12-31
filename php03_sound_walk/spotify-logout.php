<?php
// Spotify との連携を解除する(セッションに入れたものを消すだけ)
session_start();

// ボタン(POST)で開いたときだけ消す
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  unset($_SESSION["spotify_token"]);    // 入場証
  unset($_SESSION["spotify_refresh"]);  // 引換券
  unset($_SESSION["spotify_expires"]);  // 切れる時刻
}

// 散歩の準備の画面に戻る
header("Location: start.php");
exit();
