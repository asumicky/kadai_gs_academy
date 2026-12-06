# 課題提出：おしマネ

## 1. 制作アプリのタイトル

おしマネ（推し活×マネー）

## 2. 制作アプリの説明（40文字程度）

推し活の出費も家族の支出もまとめて記録し、今月のカテゴリ別の割合をひと目で見られる家計簿アプリ

## 3. 工夫した点・こだわった点

### JSを `type="module"` で読み込んでいる

```html
<script type="module" src="js/main.js"></script>
```

#### `type="module"` にした理由

- Firebaseのログイン機能やデータベース機能は、`import` を使って読み込む必要がある
- `import` は、`type="module"` を付けたJSの中でしか使えない
- 付けないと `Cannot use import statement outside a module` というエラーになり、JSがまったく動かなくなる
- `type="module"` のJSは `index.html` をダブルクリックで開くと動かない。このアプリは Firebase Hosting で公開して確認している（理由は「apiKey をリポジトリに書かない」を参照）

### データを守るための設定

Firebase側で次の設定をしてデータを守っている。

- Firestoreはテストモードではなく、本番環境モードで作った
- セキュリティルールで、ログインした本人だけが自分のデータを読み書きできるようにした

```text
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /members/{userId}/expenseRecords/{docId} {
      allow read, write: if request.auth != null && request.auth.uid == userId;
    }
  }
}
```

- `match /members/{userId}/expenseRecords/{docId}`：`members` → ユーザーのID → `expenseRecords` → 支出1件、という保存場所に対するルール
- `request.auth != null`：ログインしている
- `request.auth.uid == userId`：ログインした人のIDと、保存場所のIDが同じ
- 1行目の `{database}` はFirebaseの決まった書き方で、JSの変数 `database` とは関係ない

- 承認済みドメインで、ログインできる場所を Hosting のドメイン（`expense-app-56f7b.web.app`）などに限っている

### apiKey をリポジトリに書かない

最初は `main.js` に `firebaseConfig`（apiKey を含む）を直接書いて、GitHub Pages で公開していた。
APIキーは表に出さないのが基本なので、Firebase Hosting に移して、リポジトリからキーを消した。

```js
// Hosting が自動で用意する設定ファイルを読み込む
const configResponse = await fetch("/__/firebase/init.json");
const firebaseConfig = await configResponse.json();
```

- `/__/firebase/init.json` は、Firebase Hosting がプロジェクトの設定を返す特別なファイル
- 設定をコードに書かないので、GitHub に apiKey が載らない
- このファイルは Hosting の上でしか読めないため、Live Server や GitHub Pages では動かない
- 公開したページをブラウザで開くと apiKey は見える。これは Hosting でも変わらないので、データはセキュリティルールで守る

過去のコミットにはキーが残っているため、Google Cloud Console でキーに次の制限をかけた。

- アプリケーションの制限：`https://expense-app-56f7b.web.app/*` と `https://expense-app-56f7b.firebaseapp.com/*` からだけ使える
- API の制限：Firebase が使う API だけ

公開URL：<https://expense-app-56f7b.web.app>

### 入力欄に `box-sizing: border-box` を指定している

```css
.form-group input,
.form-group select {
  width: 100%;
  padding: 6px 8px;
  box-sizing: border-box;
}
```

#### `border-box` にした理由

- 何も指定しないと、`width: 100%` に `padding` と枠線の太さが**足された**大きさになる
- そのため、入力欄が親の枠より少し大きくなって、右側にはみ出してしまう
- `box-sizing: border-box` を付けると、`padding` と枠線も**含めて** `width: 100%` になるので、はみ出さずに横幅がぴったりそろう

### `if` と `try` / `catch` / `finally` の違い

#### `if`：結果がわかっている条件を、自分でチェックする

日付が空かどうかは、入力欄を見ればすぐわかる。

```js
if (!selectedDate) {
  formError.textContent = "日付を入れてください";
  return;
}
```

#### `try` / `catch`：やってみるまで結果がわからない処理に備える

保存できるかどうかは、ネットの状態や権限によるので、やってみるまでわからない。
`try` で保存を試し、失敗したら `catch` で画面にエラーを出す。

#### `finally`：成功しても失敗しても、最後に必ずやる

保存中は連打を防ぐため、登録ボタンを押せなくしている。
`finally` でボタンを元に戻すので、保存に失敗してもボタンが押せないまま固まらない。

```js
try {
  await addDoc(...);         // 保存してみる
} catch (saveError) {
  formError.textContent = "保存できませんでした: " + saveError.message;
} finally {
  addBtn.disabled = false;   // 成功でも失敗でもボタンを戻す
}
```

## データの持ち方（Firestore）

### 保存先

支出は、ログインしたユーザーごとに分けて保存している。

```text
members（コレクション）
 └ {uid}（ドキュメント）
     └ expenseRecords（コレクション）
         └ {ドキュメントID}（ドキュメント：支出1件）
```

| 用語 | 意味 |
| --- | --- |
| コレクション | 同じ種類のデータをまとめる箱（Excelの表） |
| ドキュメント | 箱の中のデータ1件（Excelの1行） |
| ドキュメントID | ドキュメントごとに付く、ほかとかぶらない名前 |
| `uid` | ログインした人ごとにFirebaseが付けるID。同じアカウントならいつも同じ |

### コードでの使い方

ログイン時に `loginUser.uid` を `loginUserId` に入れ、保存先の `{uid}` に使っている。
登録・一覧・削除は、どれも同じ保存先 `collection(database, "members", loginUserId, "expenseRecords")` を使う。

```js
// 登録：1件追加する（ドキュメントIDは自動で付く）
addDoc(collection(database, "members", loginUserId, "expenseRecords"), { ... });

// 一覧：取得して、データが変わるたびに画面を更新する
onSnapshot(query(collection(database, "members", loginUserId, "expenseRecords"), orderBy("date", "desc")), ...);

// 削除：削除ボタンの data-id に入れたドキュメントIDで、その1件を消す
deleteDoc(doc(database, "members", loginUserId, "expenseRecords", id));
```

### セキュリティルールとの関係

保存先に `uid` を入れているので、ルールで「ログインした人の `uid` と保存先の `uid` が同じときだけ」読み書きを許可できる（ルールは「データを守るための設定」を参照）。

### Firebase Console での確認場所

- 支出データ：「Firestore Database」→「データ」→ `members` →（`uid`）→ `expenseRecords`
- `uid`：「Authentication」→「ユーザー」の「ユーザー UID」
- コレクションは1件目を保存したときに自動で作られるため、未登録のときは `members` も表示されない

## 使っているFirebaseの関数

| 関数 | やること |
| --- | --- |
| `initializeApp` | Firebaseを使い始める準備 |
| `getAuth` | ログイン機能の窓口を作る |
| `getFirestore` | データベースの窓口を作る（これを `database` に入れている） |
| `GoogleAuthProvider` | Googleでログインするための設定 |
| `signInWithPopup` | ポップアップでGoogleログイン |
| `signOut` | ログアウト |
| `onAuthStateChanged` | ログイン・ログアウトしたら教えてくれる |
| `collection` | 箱（コレクション）を指定する |
| `doc` | 箱の中の1件を指定する |
| `addDoc` | 1件追加する |
| `deleteDoc` | 1件削除する |
| `onSnapshot` | データが変わったら教えてくれる（一覧の自動更新） |
| `query` / `orderBy` | 取り出し方を決める（例：日付の新しい順） |
| `serverTimestamp` | サーバーの時刻を入れる |

## 参考にした資料

- [Firebase 公式ドキュメント](https://firebase.google.com/docs?hl=ja)
- [Webアプリに Firebase を追加する](https://firebase.google.com/docs/web/setup?hl=ja)（`initializeApp`）
- [Googleログイン](https://firebase.google.com/docs/auth/web/google-signin?hl=ja)（`getAuth`、`GoogleAuthProvider`、`signInWithPopup`）
- [Firestore を使い始める](https://firebase.google.com/docs/firestore/quickstart?hl=ja)（`getFirestore`、`addDoc` など）
- [Firestore のセキュリティルール](https://firebase.google.com/docs/firestore/security/get-started?hl=ja)

このアプリは `import { ... } from` の形で書いているため、サンプルコードは「Web modular API」のものを参考にした。
