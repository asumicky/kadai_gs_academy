// 並べ替え用に変数の箱を用意
let currentTracks = [];

// iTunes API からデータを取る
function getItunes(url) {
    return axios.get(url);
}

// 名前を比べやすい形にする（"Snow Man" と "snowman" を同じとみなす）
function normalizeName(name) {
    return name.toLowerCase().replace(/\s/g, "");
}

// 見つからなかったときの表示
// artists：アーティスト検索の結果。名前を「もしかして：」の候補ボタンにする
function showNotFound(artists) {
    $("body").addClass("is-searched");
    $("body").removeClass("has-results");
    $("#music-list").empty();
    $("#music-list").append(`<p class="empty">該当するアーティストが見つかりませんでした</p>`);

    // 同じ名前を1つにまとめる（例：Snow Man が2組いる）
    const names = artists.map(function (a) {
        return a.artistName;
    });
    const uniqueNames = [...new Set(names)];
    if (uniqueNames.length === 0) {
        return;
    }

    $("#music-list").append(`<p class="suggest-label">もしかして：</p>`);
    uniqueNames.forEach(function (name) {
        const button = $(`<button class="suggest"></button>`).text(name);
        $("#music-list").append(button);
    });
}


$("#music-list").on("click", ".suggest", function () {
    $("#artist").val($(this).text());
    $("#search").click();
});



// 背景にジャケ写を並べる
// urls：ジャケ写のURLの配列。少ないと画面が埋まらないので、40枚になるまで繰り返す
function setBackground(urls) {
    $("#bg-grid").empty();
    if (urls.length === 0) {
        return;
    }

    // ランダムに並べ替える
    const shuffled = [...urls].sort(function () {
        return Math.random() - 0.5;
    });

    for (let i = 0; i < 40; i++) {
        const src = shuffled[i % shuffled.length].replace("100x100bb", "300x300bb");
        $("#bg-grid").append(`<img src="${src}" alt="">`);
    }
}

// 検索前の背景
let topBackground = [];

// これまでに検索したアーティストのジャケ写（ロゴでトップに戻ったときに使う）
// 再読み込みしても消えないように localStorage に保存している
let searchedJackets = JSON.parse(localStorage.getItem("searchedJackets")) || [];

// 検索前の背景用に、アーティストIDを指定する lookup でアルバムを取る
// 曲やアルバムの検索（search）は転送されることがあるため
// Billboard JAPAN 2026年 年間 Artist 100 の1〜3位（Mrs. GREEN APPLE、back number、HANA）
const bgArtistIds = "962221033,302361237,1792783458";
getItunes(`https://itunes.apple.com/lookup?id=${bgArtistIds}&entity=album&limit=15&country=JP`)
  .then(function (response) {
    // アーティスト自身の情報も入っているので、アルバムだけ使う
    topBackground = response.data.results
      .filter(function (item) {
        return item.wrapperType === "collection";
      })
      .map(function (album) {
        return album.artworkUrl100;
      });

    // 前に検索したことがあれば、そのジャケ写を並べる
    if (searchedJackets.length > 0) {
        setBackground(searchedJackets);
    } else {
        setBackground(topBackground);
    }
  });



  // Enterキーでも検索できるようにする
$("#artist").on("keydown", function (e) {
  if (e.key === "Enter" && !e.isComposing) {
    $("#search").click();
  }
});


// iTunes API でアーティストを検索して、そのアーティストの曲を表示する
// ① アーティストを探す（search ＋ entity=musicArtist）→ アーティストIDがわかる
// ② IDを渡して曲をもらう（lookup ＋ entity=song）
$("#search").on("click", function () {

    // 入力欄のアーティスト名を取得
    const artist = $("#artist").val();

    // ① アーティストを探す
    const artistUrl = `https://itunes.apple.com/search?term=${encodeURIComponent(artist)}&entity=musicArtist&limit=5&country=JP`;

    getItunes(artistUrl)
    .then(function (response) {
        const artists = response.data.results;

        // 入力した名前と同じアーティストを探す（大文字小文字とスペースは無視）
        const found = artists.find(function (a) {
            return normalizeName(a.artistName) === normalizeName(artist);
        });

        if (!found) {
            showNotFound(artists);
            return;
        }

        // ② アーティストIDで曲をもらう
        const songUrl = `https://itunes.apple.com/lookup?id=${found.artistId}&entity=song&limit=200&country=JP`;

        getItunes(songUrl)
        .then(function (response) {
            console.log(response);

            // 先頭にはアーティスト自身の情報が入っているので、曲だけ残す
            const tracks = response.data.results.filter(function (item) {
                return item.wrapperType === "track";
            });

            if (tracks.length === 0) {
                showNotFound([]);
                return;
            }

            // 検索後の画面に切り替える
            $("body").addClass("is-searched");

            currentTracks = [...tracks];

            // 背景を、検索したアーティストのジャケ写に入れ替える（同じアルバムは1枚にまとめる）
            const jackets = tracks.map(function (track) {
                return track.artworkUrl100;
            });
            const uniqueJackets = [...new Set(jackets)];
            setBackground(uniqueJackets);

            // 検索したアーティストのジャケ写を、履歴に足していく
            searchedJackets = [...new Set([...searchedJackets, ...uniqueJackets])];

            // 増え続けないように、新しいものから200個だけ残す
            searchedJackets = searchedJackets.slice(-200);
            localStorage.setItem("searchedJackets", JSON.stringify(searchedJackets));

            // 最初は「隠れた名曲順」（APIが返した順番の逆）で表示する
            renderTracks([...tracks].reverse());
            $("body").addClass("has-results");
            $(".sort-button").removeClass("is-active");
            $('.sort-button[data-sort="minor"]').addClass("is-active");
        })
        .catch(function (error) {
            console.log(error);
            showNotFound([]);
        });
    })
    .catch(function (error) {
        console.log(error);
        showNotFound([]);
    });
 });


function renderTracks(list) {
    $("#music-list").empty();

    list.forEach(function (track) {
            // 1曲分のカードを作る
            const card = $(`<li class="card"></li>`);

            const jacket = $(`<img class="card-jacket" alt="">`).attr("src", track.artworkUrl100.replace("100x100bb", "300x300bb"));
            const title = $(`<p class="card-title"></p>`).text(track.trackName);
            const album = $(`<p class="card-album"></p>`).text(track.collectionName);
            const info = $(`<div class="card-info"></div>`).append(title, album);

            // 試聴：previewUrl がない曲は「試聴不可」
            let player;
            if (track.previewUrl) {
                player = $(`<audio controls controlslist="nodownload noplaybackrate" disableremoteplayback class="card-audio"></audio>`).attr("src", track.previewUrl);
            } else {
                player = $(`<p class="card-nopreview">試聴不可</p>`);
            }
            info.append(player);

            // ①検索ワード ②URL ③リンク を作って、info に追加する
            const youtube = $(`<a class="card-youtube" target="_blank">YouTubeで探す</a>`)
                .attr("href", `https://www.youtube.com/results?search_query=${encodeURIComponent(track.artistName + " " + track.trackName)}`);
            info.append(youtube);

            card.append(jacket, info);
            $("#music-list").append(card);
    });
}

// 並べ替えボタンを押したときの処理
$(".sort-button").on("click", function () {
        // ① どっちのボタンが押されたか
        const type = $(this).data("sort");
        // ② 見た目の切り替え（is-active）
        $(".sort-button").removeClass("is-active");
        $(this).addClass("is-active");
        // ③ コピーを作る
        const list = [...currentTracks];
        // ④ 並び替える
        if (type === "old") {
            // 古い順
            // 検索のところにある tracks.sort(...) をコピーして、tracks を list に変える
            list.sort(function (a, b) {
                // a と b は2曲分のデータ
                a.releaseDate = a.releaseDate || "1900-01-01T00:00:00Z";
                b.releaseDate = b.releaseDate || "1900-01-01T00:00:00Z";
                // 「a を先にしたいならマイナス、b を先にしたいならプラス」を return する
                return new Date(a.releaseDate) - new Date(b.releaseDate);
            });
        } else {
            // 人気低い順：list.reverse();
            list.reverse();
            
        }
        // ⑤ 表示し直す
        renderTracks(list);
    });

 
// すべての audio をループして、再生中のものがあれば止める
document.addEventListener("play", function (e) {
  // e.target が「今再生を始めた audio」
  $("audio").each(function () {    
  // this が「今ループで見ている audio」
    if (this !== e.target) {
      this.pause();
    }
  });
}, true);
// ロゴを押したら検索前の画面に戻る
$(".logo").on("click", function () {
    // 再生中の曲を止める（一覧から消すだけでは音が鳴り続けるため）
    $("audio").each(function () {
        this.pause();
    });

    $("body").removeClass("is-searched has-results");
    // 一度でも検索していたら、検索したアーティストのジャケ写を並べる
    if (searchedJackets.length > 0) {
        setBackground(searchedJackets);
    } else {
        setBackground(topBackground);
    }
    $("#music-list").empty();
    $("#artist").val("");
});
