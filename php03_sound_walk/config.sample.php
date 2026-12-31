<?php
// 設定ファイル(create.php・song-list.php・plan.php が include で読む)
// config.php は .gitignore に入れてあるので GitHub には上がらない
// GitHub に上がるのは、値を空にした見本の config.sample.php だけ
// 手元でもさくらでも同じ config.php を使う(さくらにもこのまま上げてよい)

// OpenRouteService(道を探すサービス)のキー
// 手元もさくらも同じキーを使う("" の中に入れる)
$ors_key = "";

// DB に接続するための情報
// $_SERVER['SERVER_NAME'] は、今開いているサーバーの名前
// 手元の XAMPP なら localhost(または 127.0.0.1)、さくらなら gs-deploy-imo.sakura.ne.jp になる
// ?? '' は、名前が取れないとき(ターミナルから動かしたときなど)は空の文字にするという意味
$server_name = $_SERVER['SERVER_NAME'] ?? '';

//Spotify のクライアント ID とクライアントシークレット
// 手元もさくらも同じ値を使う("" の中に入れる)
$spotify_client_id = "";
$spotify_client_secret = "";

// ここから下は、XAMPPとさくらで値を変える
if ($server_name === 'localhost' || $server_name === '127.0.0.1') {
  // 手元(XAMPP)の DB
  // ユーザーは root、パスワードはなし
  $dbn  = "";
  $user = "";
  $pwd  = "";
} else {
  // 本番(さくら)の DB
  // 値はさくらのコントロールパネルの「データベース」の画面で確かめる
  // dbname=データベース名、host=データベースサーバー
  $dbn  = "";
  $user = "";
  $pwd  = "";
}
