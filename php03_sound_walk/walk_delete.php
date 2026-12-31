<?php
// 散歩の記録をゴミ箱に入れる(論理削除)
// 行は消さずに、deleted_at に消した日時を入れるだけ
// ゴミ箱の画面(trash.php)から元に戻せる
// 写真と行を本当に消すのは、ゴミ箱の「完全に削除」(walk_destroy.php)

// ① 入力項目のチェック
// 一覧の「削除」リンク(walk_delete.php?id=〇)から id が届く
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

// ④ deleted_at に今の日時を入れる
// 【大事】WHERE で id を指定する(忘れると全部の記録がゴミ箱に入る)
// deleted_at IS NULL は「まだゴミ箱に入っていない記録」だけ(入れた日時を上書きしないため)
$sql = 'UPDATE walk_table SET deleted_at=now() WHERE id=:id AND deleted_at IS NULL';
$stmt = $db->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ⑤ 一覧に戻る
header("Location:song-list.php");
exit();
