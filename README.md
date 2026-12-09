# kadai_gs_academy
G'sAcademyの課題提出用フォルダ

## 学んだこと

### テンプレートリテラル（`` ` ``）の中で改行しない
`` ` `` の中の改行やスペースは、そのまま文字列に含まれる。
URLを途中で改行すると、URLに余計な空白が入って正しく動かない。

```js
// NG：改行と空白がURLに入る
`https://example.com/?q=
  ${word}`

// OK：1行で書く
`https://example.com/?q=${word}`
```

### 変数は作られた後でしか使えない
JavaScriptは上から順番に実行される。
変数を作る行より前で使うとエラーになる。

```js
// NG：tracks がまだない
currentTracks = tracks;
const tracks = [...];

// OK：作った後に使う
const tracks = [...];
currentTracks = tracks;
```

`.then` の中でエラーが起きると `.catch` に飛ぶので、
通信は成功しているのに「失敗」として扱われることがある。

### 配列は `=` ではコピーされない
`=` は同じ配列に別の名前を付けるだけ。
片方を並び替えると、もう片方も並び替わる。
中身を別の配列としてコピーするには `[...配列]` を使う。

```js
// NG：同じ配列を2つの名前で呼んでいるだけ
const original = tracks;
tracks.sort(...);   // original も並び替わる

// OK：コピーした別の配列
const original = [...tracks];
tracks.sort(...);   // original は元の順番のまま
```

`sort()` や `reverse()` は元の配列そのものを変えるので、
元の順番を残したいときは先にコピーしておく。
