# 課題提出：家計管理アプリ

## 1. 制作アプリのタイトル
**おしマネ（推し活×マネー）**

## 2. 制作アプリの説明（40文字程度）
あとでかくダミーダミーダミーダミーダミーダミーダミー

## 3. 工夫した点・こだわった点

### JSを `type="module"` で読み込んでいる

```html
<script type="module" src="js/main.js"></script>
```

**理由**
- Firebaseのログイン機能やデータベース機能は、`import` を使って読み込む必要がある
- `import` は、`type="module"` を付けたJSの中でしか使えない
- 付けないと `Cannot use import statement outside a module` というエラーになり、JSがまったく動かなくなる
- `type="module"` のJSは `index.html` をダブルクリックで開くと動かないため、Live ServerやGitHub Pagesで開いて確認する必要がある


### データを守るための設定

`firebaseConfig` はコードに書いて公開しているため、Firebase側で次の設定をしてデータを守っている。

- Firestoreはテストモードではなく、本番環境モードで作った
- セキュリティルールで、ログインした本人だけが自分のデータを読み書きできるようにした

```
allow read, write: if request.auth != null && request.auth.uid == userId;
```

- 承認済みドメインには、使う場所（`localhost` と `asumicky.github.io`）を登録した

### 入力欄に `box-sizing: border-box` を指定している

```css
.form-group input,
.form-group select {
  width: 100%;
  padding: 6px 8px;
  box-sizing: border-box;
}
```

**理由**

- 何も指定しないと、`width: 100%` に `padding` と枠線の太さが**足された**大きさになる
- そのため、入力欄が親の枠より少し大きくなって、右側にはみ出してしまう
- `box-sizing: border-box` を付けると、`padding` と枠線も**含めて** `width: 100%` になるので、はみ出さずに横幅がぴったりそろう



## データの持ち方（Firestore）

### 保存先

支出は、ログインしたユーザーごとに分けて保存している。

```
users（コレクション）
 └ {uid}（ドキュメント）
     └ transactions（コレクション）
         └ {ドキュメントID}（ドキュメント：支出1件）
```

| 用語 | 意味 |
|---|---|
| コレクション | 同じ種類のデータをまとめる箱（Excelの表） |
| ドキュメント | 箱の中のデータ1件（Excelの1行） |
| ドキュメントID | ドキュメントごとに付く、ほかとかぶらない名前 |
| `uid` | ログインした人ごとにFirebaseが付けるID。同じアカウントならいつも同じ |

### コードでの使い方

ログイン時に `user.uid` を `currentUid` に入れ、保存先の `{uid}` に使っている。
登録・一覧・削除は、どれも同じ保存先 `collection(db, "users", currentUid, "transactions")` を使う。

```js
// 登録：1件追加する（ドキュメントIDは自動で付く）
addDoc(collection(db, "users", currentUid, "transactions"), { ... });

// 一覧：取得して、データが変わるたびに画面を更新する
onSnapshot(query(collection(db, "users", currentUid, "transactions"), orderBy("date", "desc")), ...);

// 削除：削除ボタンの data-id に入れたドキュメントIDで、その1件を消す
deleteDoc(doc(db, "users", currentUid, "transactions", id));
```

### セキュリティルールとの関係

保存先に `uid` を入れているので、ルールで「ログインした人の `uid` と保存先の `uid` が同じときだけ」読み書きを許可できる（ルールは「データを守るための設定」を参照）。

### Firebase Console での確認場所

- 支出データ：「Firestore Database」→「データ」→ `users` →（`uid`）→ `transactions`
- `uid`：「Authentication」→「ユーザー」の「ユーザー UID」
- コレクションは1件目を保存したときに自動で作られるため、未登録のときは `users` も表示されない


## 参考にした資料

- [Firebase 公式ドキュメント](https://firebase.google.com/docs?hl=ja)
- [Webアプリに Firebase を追加する](https://firebase.google.com/docs/web/setup?hl=ja)（`initializeApp`）
- [Googleログイン](https://firebase.google.com/docs/auth/web/google-signin?hl=ja)（`getAuth`、`GoogleAuthProvider`、`signInWithPopup`）
- [Firestore を使い始める](https://firebase.google.com/docs/firestore/quickstart?hl=ja)（`getFirestore`、`addDoc` など）
- [Firestore のセキュリティルール](https://firebase.google.com/docs/firestore/security/get-started?hl=ja)

このアプリは `import { ... } from` の形で書いているため、サンプルコードは「Web modular API」のものを参考にした。