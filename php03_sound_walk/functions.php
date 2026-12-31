<?php
// いろいろなファイルで使う処理をまとめておくファイル
// 使うファイルの上で include("functions.php"); と書くと、ここの関数が使える

// DB に接続して、接続したもの(PDO)を返す
function connect_to_db()
{
  // 接続に必要な情報($dbn・$user・$pwd)は config.php に書いてある
  // 関数の中で include すると、関数の中で $dbn などが使える
  // config.php は GitHub に上げないファイル(見本は config.sample.php)
  include("config.php");
  try {
    return new PDO($dbn, $user, $pwd);
  } catch (PDOException $e) {
    echo json_encode(["db error" => "{$e->getMessage()}"]);
    exit();
  }
}
