<?php
// ゴミ箱の記録を完全に削除する(物理削除)
// DB の行を消す前に、その記録の写真のファイルも data/photos から消す
// 消すと元に戻せないので、ゴミ箱に入っている記録(deleted_at が入っているもの)だけを消す

// ① 入力項目のチェック
// ゴミ箱の「完全に削除」リンク(walk_destroy.php?id=〇)から id が届く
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

// ④ 消す前に、その記録の写真のファイル名を取り出す
// 先に DB の行を消すと、どの写真だったかがわからなくなるため
$sql = 'SELECT photos FROM walk_table WHERE id=:id AND deleted_at IS NOT NULL';
$stmt = $db->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}
$record = $stmt->fetch(PDO::FETCH_ASSOC);

// ない id や、ゴミ箱に入っていない記録のときは fetch が false になるので、何もせずゴミ箱に戻る
if (!$record) {
  header("Location:trash.php");
  exit();
}

// ⑤ 写真のファイルを1枚ずつ消す
// photos には ["a1b2.jpg","c3d4.jpg"] のような JSON の文字が入っているので、配列に戻す
$photos = json_decode($record['photos'], true);
if (!is_array($photos)) {
  $photos = [];
}
foreach ($photos as $photo) {
  // basename でファイル名だけにする(../ などで別の場所のファイルを消されないため)
  $path = "data/photos/" . basename($photo);
  // ファイルがあるときだけ消す(unlink はファイルを消す命令)
  if (is_file($path)) {
    unlink($path);
  }
}

// ⑥ DB の行を消す
// 【大事】WHERE で id を指定する(忘れると全部の記録が消えて、元に戻せない)
$sql = 'DELETE FROM walk_table WHERE id=:id AND deleted_at IS NOT NULL';
$stmt = $db->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
try {
  $status = $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

// ⑦ ゴミ箱に戻る
header("Location:trash.php");
exit();
