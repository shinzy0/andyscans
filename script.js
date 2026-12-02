// guests: the history is saved in the browser (localStorage)

var body = document.body;
var isGuest = body.getAttribute("data-guest") == "yes";
var page = body.getAttribute("data-page");

function getHistory() {
    var saved = localStorage.getItem("andyscans_history");
    if (saved) {
        return JSON.parse(saved);
    }
    return [];
}

function saveHistory(list) {
    localStorage.setItem("andyscans_history", JSON.stringify(list));
}


// reader page: remember the chapter the guest opened
if (isGuest && page == "read") {
    var id = body.getAttribute("data-series-id");
    var oldList = getHistory();
    var newList = [];

    for (var i = 0; i < oldList.length; i++) {
        if (oldList[i].id != id) {
            newList.push(oldList[i]);
        }
    }
    newList.unshift({
        id: id,
        title: body.getAttribute("data-title"),
        type: body.getAttribute("data-type"),
        hue: body.getAttribute("data-hue"),
        cover: body.getAttribute("data-cover"),
        chapter: body.getAttribute("data-chapter")
    });
    saveHistory(newList.slice(0, 50));
}


// my library page: show the guest history
var historyBox = document.getElementById("guest-history");
if (historyBox) {
    var items = getHistory();

    if (items.length == 0) {
        document.getElementById("guest-empty").hidden = false;
    } else {
        document.getElementById("guest-clear").hidden = false;
    }

    for (var j = 0; j < items.length; j++) {
        var item = items[j];

        var card = document.createElement("a");
        card.className = "book-card";
        card.href = "index.php?page=series&id=" + item.id;

        var cover = document.createElement("div");
        cover.className = "book-cover";
        if (item.cover) {
            cover.style.backgroundImage = "url(uploads/" + item.cover + ")";
        } else {
            cover.style.background = "hsl(" + item.hue + ", 70%, 60%)";
        }

        var type = document.createElement("span");
        type.className = "book-type";
        type.textContent = item.type;

        var title = document.createElement("span");
        title.className = "book-title";
        title.textContent = item.title;

        var info = document.createElement("p");
        info.className = "book-info";
        if (item.cover) {
            info.textContent = item.title + " - Chapter " + item.chapter;
        } else {
            info.textContent = "Chapter " + item.chapter;
        }

        if (!item.cover) {
            cover.appendChild(type);
            cover.appendChild(title);
        }
        card.appendChild(cover);
        card.appendChild(info);
        historyBox.appendChild(card);
    }

    document.getElementById("guest-clear").onclick = function () {
        saveHistory([]);
        location.reload();
    };
}


// series page: show where the guest stopped
if (isGuest && page == "series") {
    var seriesId = body.getAttribute("data-series-id");
    var list = getHistory();

    for (var k = 0; k < list.length; k++) {
        if (list[k].id == seriesId) {
            var button = document.getElementById("read-button");
            button.textContent = "Continue chapter " + list[k].chapter;
            button.href = "index.php?page=read&id=" + seriesId + "&c=" + list[k].chapter;

            var link = document.querySelector('.chapter-list a[data-chapter="' + list[k].chapter + '"]');
            if (link) {
                var tag = document.createElement("span");
                tag.className = "last-read";
                tag.textContent = "Last read";
                link.appendChild(tag);
            }
        }
    }
}


// register and login pages: show password checkbox
var showBox = document.getElementById("show-password");
if (showBox) {
    showBox.onchange = function () {
        var passwordBox = document.getElementById("password");
        if (showBox.checked) {
            passwordBox.type = "text";
        } else {
            passwordBox.type = "password";
        }
    };
}


// write page: show the chosen cover picture before it is uploaded
var coverInput = document.getElementById("cover");
if (coverInput) {
    coverInput.onchange = function () {
        var file = coverInput.files[0];
        if (file) {
            var box = document.getElementById("cover-preview");
            box.style.backgroundImage = "url(" + URL.createObjectURL(file) + ")";
            box.textContent = "";
        }
    };
}


// chapter page: say how many pictures were picked
var pagesInput = document.getElementById("pages");
if (pagesInput) {
    pagesInput.onchange = function () {
        var howMany = pagesInput.files.length;
        if (howMany > 100) {
            document.getElementById("pages-info").textContent = howMany + " pages selected. That is too many, 100 is the most for one chapter.";
        } else {
            document.getElementById("pages-info").textContent = howMany + " pages selected";
        }
    };
}


// write and edit story pages: choose at most 5 genres
var genreList = document.getElementById("genre-list");
if (genreList) {
    var genreBoxes = genreList.getElementsByTagName("input");

    var updateGenres = function () {
        var checked = 0;
        for (var g = 0; g < genreBoxes.length; g++) {
            if (genreBoxes[g].checked) {
                checked++;
            }
        }
        for (var h = 0; h < genreBoxes.length; h++) {
            // when 5 are chosen, the other boxes are switched off
            genreBoxes[h].disabled = (checked >= 5 && !genreBoxes[h].checked);
            if (genreBoxes[h].disabled) {
                genreBoxes[h].parentNode.className = "genre-box off";
            } else {
                genreBoxes[h].parentNode.className = "genre-box";
            }
        }
        document.getElementById("genre-count").textContent = checked + " of 5 genres chosen";
    };

    for (var m = 0; m < genreBoxes.length; m++) {
        genreBoxes[m].onchange = updateGenres;
    }
    updateGenres();
}


// comment box: an emoji button adds the emoji where the cursor is
var commentBox = document.getElementById("comment-box");
if (commentBox) {
    var emojiButtons = document.getElementsByClassName("emoji-button");
    for (var n = 0; n < emojiButtons.length; n++) {
        emojiButtons[n].onclick = function () {
            var start = commentBox.selectionStart;
            var end = commentBox.selectionEnd;
            commentBox.value = commentBox.value.substring(0, start) + this.textContent + commentBox.value.substring(end);
            commentBox.focus();
            commentBox.selectionStart = start + this.textContent.length;
            commentBox.selectionEnd = start + this.textContent.length;
        };
    }
}


// forms that ask "are you sure?" first (delete buttons)
var confirmForms = document.querySelectorAll("form[data-confirm]");
for (var q = 0; q < confirmForms.length; q++) {
    confirmForms[q].onsubmit = function () {
        return confirm(this.getAttribute("data-confirm"));
    };
}


// comments: the "-" button hides or shows one comment
var collapseButtons = document.getElementsByClassName("dc-collapse");
for (var x = 0; x < collapseButtons.length; x++) {
    collapseButtons[x].onclick = function () {
        this.parentNode.parentNode.classList.toggle("collapsed");
    };
}


// comments: the button under a comment hides or shows its replies
var replyToggles = document.getElementsByClassName("dc-replies-toggle");
for (var r = 0; r < replyToggles.length; r++) {
    replyToggles[r].onclick = function () {
        var card = this.parentNode.parentNode;
        var howMany = this.getAttribute("data-count");
        card.classList.toggle("replies-hidden");
        if (card.classList.contains("replies-hidden")) {
            this.textContent = "Show replies (" + howMany + ")";
        } else {
            this.textContent = "Hide replies (" + howMany + ")";
        }
    };
}
