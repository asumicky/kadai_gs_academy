<?php
// ゴミ箱の記録を元に戻す
// deleted_at を NULL(空)に戻すと、散歩の記録の一覧にまた出るようになる

// ① 入力項目のチェック
// ゴミ箱の「元に戻す」リンク(walk_restore.php?id=〇)から id が届く
if (
  !isset($_GET['id']) || $_GET['id'] === ''
) {
  exit('paramError');
}

// ② データ受け取り
$id = $_GET['id'];

// ③ DB接続
include("functions.php");
$db = connect_to_db();

// ④ deleted_at を NULL に戻す
// 【大事】WHERE で id を指定する(忘れると、ゴミ箱の記録が全部戻る)
$sql = 'UPDATE walk_table SET deleted_at=NULL WHERE id=:id';
$stmt = $db->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ⑤ ゴミ箱に戻る
header("Location:trash.php");
exit();
