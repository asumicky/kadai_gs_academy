# APIキーをGitHubから消す手順

おしマネの `main.js` には、Firebase の設定（`firebaseConfig`）が直接書いてあり、apiKey が GitHub に公開されている。
この資料は、apiKey をリポジトリから消し、Firebase Hosting で公開し直すまでの仕組みと手順をまとめたもの。

## 1. 今の状態

- `expense-app/js/main.js` の `firebaseConfig` に、apiKey・appId などが書いてある
- `expense-app/ai/js/main.js`（AIが作った元のコード）にも、同じ設定が書いてある
- 公開は GitHub Pages で、GitHub に上がっているファイルをそのまま表示している
- 過去のコミット（少なくとも3件）にも apiKey が残っている

## 2. 仕組み：Hosting にするとキーを書かなくてよくなる理由

Firebase Hosting で公開すると、Firebase が `/__/firebase/init.json` という特別なファイルを自動で用意する。
中身は、そのプロジェクトの `firebaseConfig` と同じもの。

`main.js` では、設定を自分で書く代わりに、このファイルを読み込んで使う。

```js
// 前：設定をコードに直接書く（GitHubにキーが載る）
const firebaseConfig = { apiKey: "...", ... };

// 後：Hostingが用意した設定を読み込む（GitHubにキーが載らない）
const response = await fetch("/__/firebase/init.json");
const firebaseConfig = await response.json();
```

その結果、次のようになる。

| | GitHub Pages（今） | Firebase Hosting（これから） |
| --- | --- | --- |
| GitHub のリポジトリに apiKey | 載る | 載らない |
| 公開したアプリをブラウザで開いたとき | 見える | 見える |
| データを守るもの | セキュリティルール・承認済みドメイン | 同じ |

ブラウザで動くアプリなので、公開したページからは apiKey が見える。これは Hosting でも変わらない。
変わるのは「GitHub のリポジトリにキーを置かなくて済む」こと。

`init.json` は Hosting の上か、手元の Firebase エミュレーターでしか読めない。
そのため、移行後は Live Server と GitHub Pages では動かなくなる。

## 3. 手順

担当の欄は、Claude がやるか、自分でやるか。

| 順番 | やること | 担当 |
| --- | --- | --- |
| 1 | `main.js` の `firebaseConfig` を、`init.json` を読み込む書き方に変える | Claude |
| 2 | `ai/js/main.js` の設定を消す（参考用のコピーなので、キーの部分だけ空にする） | Claude |
| 3 | `firebase.json` と `.firebaserc` を作る（どのフォルダを公開するかの設定） | Claude |
| 4 | Firebase CLI をインストールする：`npm install -g firebase-tools` | 自分 |
| 5 | ターミナルで `firebase login` し、Googleアカウントでログインする | 自分 |
| 6 | `expense-app` で `firebase deploy --only hosting` を実行する | 自分 |
| 7 | 表示されたURL（`https://expense-app-56f7b.web.app`）を開き、ログイン・登録・削除を確認する | 自分 |
| 8 | Authentication の「承認済みドメイン」に `expense-app-56f7b.web.app` があるか確認する（ふつうは自動で入る） | 自分 |
| 9 | コミットしてプッシュする | 自分 |
| 10 | 提出フォームの「課題URL」を Hosting のURLに変える | 自分 |

## 4. 過去のコミットに残ったキーへの対応

ファイルから消しても、GitHub のコミット履歴には前のキーが残る。対応は次の3段階で、上ほど手軽。

1. **キーに制限をかける**（Google Cloud Console →「APIとサービス」→「認証情報」→ 該当のキー）
   「アプリケーションの制限」を「ウェブサイト」にし、`expense-app-56f7b.web.app/*` と `expense-app-56f7b.firebaseapp.com/*` を登録する。
   ほかのサイトからはこのキーが使えなくなる。
2. **キーを作り直す**
   同じ画面で新しいキーを作って制限をかけ、古いキーを削除する。履歴に残った古いキーは使えなくなる。
3. **履歴から消す**
   `git filter-repo` で全コミットからキーを消し、強制プッシュする。
   リポジトリ全体（じゃんけんなど、ほかの課題も含む）の履歴が書き換わるので、元に戻せない。
   記事にあるとおり、一度公開したキーは履歴を消しても漏れたものとして扱うのが基本なので、2をやっていれば必須ではない。

どこまでやるかは、学校の講師・メンターに確認する。

## 5. 確認すること

- [ ] `main.js` と `ai/js/main.js` に apiKey が残っていない（`grep -rn "AIza" .` で何も出ない）
- [ ] Hosting のURLでログイン・登録・一覧・削除・ダッシュボードが動く
- [ ] 提出フォームの課題URLを Hosting のURLに変えた
- [ ] readme の「データを守るための設定」の内容を、Hosting に合わせて直した
