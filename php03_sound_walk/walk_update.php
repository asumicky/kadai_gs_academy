<?php
// 編集画面(walk_edit.php)から届いた内容で、散歩の記録を書きかえる

// ① 入力項目のチェック
// 出発地点と id は空ならエラー
// ひとことは書かなくてもよいので、届いているか(isset)だけ見る
if (
  !isset($_POST['place']) || $_POST['place'] === '' ||
  !isset($_POST['comment']) ||
  !isset($_POST['id']) || $_POST['id'] === ''
) {
  exit('paramError');
}

// ② データ受け取り
$place = $_POST['place'];      // 出発地点
$comment = $_POST['comment'];  // ひとこと(空でもよい)
$id = $_POST['id'];            // どの記録か(編集画面の hidden から届く)

// ③ DB接続
include("functions.php");
$db = connect_to_db();

// ④ SQL を作る
// 書きかえるのは出発地点とひとことだけ(距離・道・曲は実際に歩いた記録なので変えない)
// updated_at には now() で今の日時を入れる
// 【大事】WHERE で id を指定する(忘れると全部の記録が書きかわる)
// deleted_at IS NULL で、ゴミ箱に入れた記録は書きかえない
$sql = 'UPDATE walk_table SET place=:place, comment=:comment, updated_at=now() WHERE id=:id AND deleted_at IS NULL';

// ⑤ prepare → bindValue → try の中で execute
$stmt = $db->prepare($sql);
$stmt->bindValue(':place', $place, PDO::PARAM_STR);
$stmt->bindValue(':comment', $comment, PDO::PARAM_STR);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ⑥ 一覧に戻る
header("Location:song-list.php");
exit();
