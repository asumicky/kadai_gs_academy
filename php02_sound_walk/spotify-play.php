<?php
// 散歩中の画面(walk.php)の JavaScript から呼ばれて、Spotify を操作するページ
// 画面は出さず、結果を JSON で返す
// Client Secret やトークンをブラウザに出さないために、PHP を間にはさむ
//
// 届く action の種類
// search:プランの曲を Spotify で探す / play:曲を流す
// pause:止める / resume:続きから流す / state:今どの曲が流れているかを見る
session_start();
include("config.php");
include("spotify-token.php");

// 結果を JSON で返して終わる関数
function answer($data) {
  header("Content-Type: application/json; charset=UTF-8");
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit();
}

// うまくいかなかったときに、番号からメッセージを決めて返す関数
function answer_error($code) {
  $message = "Spotify につながりませんでした(" . $code . ")";
  if ($code == 403) {
    $message = "このアカウントでは Spotify を操作できません(403)";
  } else if ($code == 404) {
    $message = "スマホの Spotify が見つかりません。Spotify アプリで何か1曲流してから、もう一度押してください";
  } else if ($code == 429) {
    $message = "Spotify が混み合っています。少し待ってください(429)";
  }
  answer(["ok" => false, "message" => $message]);
}

// 文字を比べやすい形にする関数(空白をなくして小文字にする)
function simple_text($text) {
  return mb_strtolower(preg_replace("/\s+/u", "", $text));
}

// スマホの Spotify を探して ID を返す関数(PC から流れないように、種類が Smartphone のものだけ)
function find_phone($token) {
  [$code, $data] = spotify_api("GET", "https://api.spotify.com/v1/me/player/devices", $token);
  if ($code != 200) {
    answer_error($code);
  }
  foreach ($data["devices"] ?? [] as $device) {
    if ($device["type"] == "Smartphone" && !empty($device["id"])) {
      return $device["id"];
    }
  }
  answer_error(404);  // スマホがなかった
}

// ボタンや JavaScript から(POST で)呼ばれたときだけ動かす
if ($_SERVER["REQUEST_METHOD"] != "POST") {
  answer(["ok" => false, "message" => "このページは直接開けません"]);
}

// 使えるトークンをもらう(切れそうなら自動で取り直す)
$token = get_spotify_token($spotify_client_id, $spotify_client_secret);
// セッションを使い終わったことを伝える(ほかの呼び出しを待たせないため)
session_write_close();
if ($token == "") {
  answer(["ok" => false, "message" => "Spotify のログインが切れています"]);
}

$action = $_POST["action"] ?? "";

// ===== プランの曲を Spotify で探す =====
if ($action == "search") {
  $songs = json_decode($_POST["songs"] ?? "[]", true);
  if (!is_array($songs)) {
    $songs = [];
  }

  $found = [];   // 一度探した曲を覚えておく(同じ曲を何度も探さないため)
  $tracks = [];  // プランと同じ順番に並べた結果。見つからない曲は null
  foreach ($songs as $item) {
    $song = (string)($item["song"] ?? "");
    $artist = (string)($item["artist"] ?? "");
    $key = $song . "|" . $artist;

    if (!array_key_exists($key, $found)) {
      $found[$key] = null;
      $url = "https://api.spotify.com/v1/search?type=track&limit=5&q=" . urlencode($song . " " . $artist);
      [$code, $data] = spotify_api("GET", $url, $token);
      if ($code != 200) {
        answer_error($code);
      }
      // 曲名かアーティスト名が合うものを選ぶ(曲名が合うものを優先)
      // iTunes と Spotify でアーティスト名の書き方がちがうことがあるので、どちらかが合えばよいことにする
      $best = null;
      foreach ($data["tracks"]["items"] ?? [] as $track) {
        if (simple_text($track["name"]) == simple_text($song)) {
          $best = $track;
          break;
        }
        if ($best == null && simple_text($track["artists"][0]["name"]) == simple_text($artist)) {
          $best = $track;
        }
      }
      if ($best != null) {
        // 画面に出すのに使うものだけを返す(DB には保存しない)
        $found[$key] = [
          "uri" => $best["uri"],
          "song" => $best["name"],
          "artist" => implode(", ", array_column($best["artists"], "name")),
          "artwork" => $best["album"]["images"][0]["url"] ?? "",
          "url" => $best["external_urls"]["spotify"] ?? "https://open.spotify.com/",
        ];
      }
    }
    $tracks[] = $found[$key];
  }
  answer(["ok" => true, "tracks" => $tracks]);
}

// ===== 曲を流す =====
if ($action == "play") {
  // 今の曲から最後の曲までの並び。まとめて渡すと、曲が終わったら Spotify が自動で次へ進む
  $uris = json_decode($_POST["uris"] ?? "[]", true);
  if (!is_array($uris) || count($uris) == 0) {
    answer(["ok" => false, "message" => "流す曲がありません"]);
  }
  $uris = array_slice($uris, 0, 50);  // 一度に渡すのは50曲まで
  $device = "device_id=" . urlencode(find_phone($token));

  // 先にシャッフルを切ってから流す(プランの順番で流すため)
  [$code, $data] = spotify_api("PUT", "https://api.spotify.com/v1/me/player/shuffle?state=false&" . $device, $token);
  [$code, $data] = spotify_api("PUT", "https://api.spotify.com/v1/me/player/play?" . $device, $token, ["uris" => $uris]);
  if ($code < 200 || $code >= 300) {
    answer_error($code);
  }
  answer(["ok" => true]);
}

// ===== 止める・続きから流す =====
if ($action == "pause" || $action == "resume") {
  $name = $action == "pause" ? "pause" : "play";
  $url = "https://api.spotify.com/v1/me/player/" . $name;
  if ($action == "resume") {
    $url .= "?device_id=" . urlencode(find_phone($token));
  }
  [$code, $data] = spotify_api("PUT", $url, $token);
  if ($code < 200 || $code >= 300) {
    answer_error($code);
  }
  answer(["ok" => true]);
}

// ===== 今どの曲が流れているかを見る =====
if ($action == "state") {
  [$code, $data] = spotify_api("GET", "https://api.spotify.com/v1/me/player", $token);
  // 204 は「今は何も流れていない」
  if ($code != 200 && $code != 204) {
    answer_error($code);
  }
  // 同じ曲でも国によって別の ID に置きかわることがあるので、元の ID(linked_from)も返す
  $uris = [];
  if (isset($data["item"]["uri"])) {
    $uris[] = $data["item"]["uri"];
  }
  if (isset($data["item"]["linked_from"]["uri"])) {
    $uris[] = $data["item"]["linked_from"]["uri"];
  }
  answer(["ok" => true, "playing" => $data["is_playing"] ?? false, "uris" => $uris]);
}

answer(["ok" => false, "message" => "知らない操作です"]);
