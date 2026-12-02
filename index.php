<?php
/*
  AndyScans
  This one file runs the whole website.

  How to run it:
  1. Install XAMPP and start Apache and MySQL.
  2. Put these files in one folder inside xampp/htdocs (for example htdocs/andyscans):
     index.php, styles.css, script.js, logo.jpg and .htaccess
     (.htaccess lets people upload bigger pictures, up to 25 MB)
  3. Open http://localhost/andyscans/ in your browser.

  The database and the tables are made automatically the first time you open it.
  Pictures that people upload are saved in a folder called uploads (the site makes it by itself).
  The first member that registers becomes the admin and gets an Admin button.
  If your MySQL has a password, type it in DB_PASS below.
*/

session_start();

define("DB_HOST", "localhost");
define("DB_NAME", "AndyScans");
define("DB_USER", "root");
define("DB_PASS", "");
define("UPLOAD_DIR", __DIR__ . "/uploads/");

$types = ["Manhwa", "Manga", "Manhua", "Comic", "Novel", "Book", "Kids story", "Story"];

// members can only write these, the admin can post every type
$member_types = ["Novel", "Book", "Kids story"];

$genres = ["Action", "Adventure", "Comedy", "Crime", "Cultivation", "Drama", "Fantasy", "Historical", "Horror", "Isekai",
    "Magic", "Martial Arts", "Mecha", "Military", "Mystery", "Psychological", "Reincarnation", "Romance", "School Life",
    "Sci-Fi", "Slice of Life", "Sports", "Superhero", "Supernatural", "System", "Thriller", "Tragedy", "Other"];
$statuses = ["Ongoing", "Completed", "Hiatus"];

// special effects for names, only the admin can give them to members
$name_styles = ["fire" => "Fire", "ice" => "Ice", "gold" => "Gold", "rainbow" => "Rainbow", "neon" => "Neon", "royal" => "Royal",
    "glitch" => "Glitch", "galaxy" => "Galaxy", "toxic" => "Toxic", "lightning" => "Lightning", "lava" => "Lava",
    "ocean" => "Ocean", "aurora" => "Aurora", "hologram" => "Hologram", "sparkle" => "Sparkle"];

// the looks a title (badge) can have, they are all animated
$badge_styles = ["classic" => "Classic", "glow" => "Glow", "gold" => "Gold", "fire" => "Fire", "ice" => "Ice", "neon" => "Neon",
    "rainbow" => "Rainbow", "royal" => "Royal", "shadow" => "Shadow", "toxic" => "Toxic"];

// the emoji buttons under the comment box
// the five reactions under a chapter
$reaction_list = ["like" => "👍", "love" => "❤️", "angry" => "😡", "sad" => "😢", "laugh" => "😂"];

$emojis = ["😀", "😂", "🤣", "😍", "🥹", "😭", "😡", "😮", "👍", "👏", "🙏", "💖", "🔥", "✨", "🎉", "💀"];

// connect to mysql
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Cannot connect to MySQL. Is it running in XAMPP?");
}

// make the database and tables
$pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4");
$pdo->exec("USE " . DB_NAME);

$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    birthday DATE NOT NULL,
    bio VARCHAR(300) NOT NULL DEFAULT '',
    avatar VARCHAR(255) NOT NULL DEFAULT '',
    role VARCHAR(10) NOT NULL DEFAULT 'user',
    name_style VARCHAR(20) NOT NULL DEFAULT '',
    custom_title VARCHAR(30) NOT NULL DEFAULT '',
    title_id INT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    type VARCHAR(20) NOT NULL,
    status VARCHAR(20) NOT NULL,
    hue INT NOT NULL,
    chapters INT NOT NULL,
    popularity INT NOT NULL,
    summary VARCHAR(300) NOT NULL,
    genre VARCHAR(255) NOT NULL DEFAULT '',
    cover VARCHAR(255) NOT NULL DEFAULT '',
    author_name VARCHAR(100) NOT NULL DEFAULT '',
    user_id INT NULL,
    updated_at DATETIME NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS favourites (
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, series_id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS history (
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    chapter INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, series_id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    series_id INT NOT NULL,
    chapter_number INT NOT NULL DEFAULT 0,
    parent_id INT NOT NULL DEFAULT 0,
    user_id INT NOT NULL,
    body VARCHAR(1000) NOT NULL,
    edited TINYINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS chapter_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    series_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS ratings (
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    stars INT NOT NULL,
    PRIMARY KEY (user_id, series_id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS chapters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    series_id INT NOT NULL,
    chapter_number INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS chapter_pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chapter_id INT NOT NULL,
    page_number INT NOT NULL,
    file VARCHAR(255) NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS comment_likes (
    user_id INT NOT NULL,
    comment_id INT NOT NULL,
    PRIMARY KEY (user_id, comment_id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS reactions (
    user_id INT NOT NULL,
    series_id INT NOT NULL,
    chapter_number INT NOT NULL,
    reaction VARCHAR(10) NOT NULL,
    PRIMARY KEY (user_id, series_id, chapter_number)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS titles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL,
    min_points INT NOT NULL DEFAULT 0,
    given_only TINYINT NOT NULL DEFAULT 0,
    style VARCHAR(20) NOT NULL DEFAULT 'classic'
)");

// if you ran an older version of this site, these columns are missing, so add them
function add_column($pdo, $table, $column, $definition) {
    $found = $pdo->query("SHOW COLUMNS FROM " . $table . " LIKE '" . $column . "'")->fetch();
    if (!$found) {
        $pdo->exec("ALTER TABLE " . $table . " ADD " . $column . " " . $definition);
    }
}
add_column($pdo, "users", "bio", "VARCHAR(300) NOT NULL DEFAULT ''");
add_column($pdo, "users", "avatar", "VARCHAR(255) NOT NULL DEFAULT ''");
add_column($pdo, "series", "genre", "VARCHAR(255) NOT NULL DEFAULT ''");
add_column($pdo, "series", "cover", "VARCHAR(255) NOT NULL DEFAULT ''");
add_column($pdo, "series", "user_id", "INT NULL");
add_column($pdo, "series", "author_name", "VARCHAR(100) NOT NULL DEFAULT ''");
add_column($pdo, "users", "role", "VARCHAR(10) NOT NULL DEFAULT 'user'");
add_column($pdo, "users", "name_style", "VARCHAR(20) NOT NULL DEFAULT ''");
add_column($pdo, "users", "custom_title", "VARCHAR(30) NOT NULL DEFAULT ''");
add_column($pdo, "users", "title_id", "INT NULL");
add_column($pdo, "comments", "chapter_number", "INT NOT NULL DEFAULT 0");
add_column($pdo, "comments", "parent_id", "INT NOT NULL DEFAULT 0");
add_column($pdo, "comments", "edited", "TINYINT NOT NULL DEFAULT 0");

// the genre box used to hold one genre, now it holds up to 5
$genre_column = $pdo->query("SHOW COLUMNS FROM series LIKE 'genre'")->fetch();
if ($genre_column && $genre_column["Type"] != "varchar(255)") {
    $pdo->exec("ALTER TABLE series MODIFY genre VARCHAR(255) NOT NULL DEFAULT ''");
}

// if the site has no admin yet, the first member that registered becomes the admin
$admin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($admin_count == 0) {
    $pdo->exec("UPDATE users SET role = 'admin' ORDER BY id LIMIT 1");
}

// the titles (badges) next to a name in the comments, the admin changes them in the Admin panel
$title_count = $pdo->query("SELECT COUNT(*) FROM titles")->fetchColumn();
if ($title_count == 0) {
    $start_titles = [["Newcomer", 0, "classic"], ["Reader", 5, "classic"], ["Bookworm", 15, "glow"], ["Scholar", 40, "royal"], ["Legend", 100, "gold"]];
    $insert = $pdo->prepare("INSERT INTO titles (name, min_points, given_only, style) VALUES (?, ?, 0, ?)");
    foreach ($start_titles as $start_title) {
        $insert->execute($start_title);
    }
}

// titles that were typed by hand in an older version become real titles
$stmt = $pdo->query("SELECT id, custom_title FROM users WHERE custom_title != '' AND title_id IS NULL");
foreach ($stmt->fetchAll() as $old_custom) {
    $find = $pdo->prepare("SELECT id FROM titles WHERE name = ?");
    $find->execute([$old_custom["custom_title"]]);
    $found = $find->fetchColumn();
    if (!$found) {
        $insert = $pdo->prepare("INSERT INTO titles (name, min_points, given_only, style) VALUES (?, 0, 1, 'gold')");
        $insert->execute([$old_custom["custom_title"]]);
        $found = $pdo->lastInsertId();
    }
    $update = $pdo->prepare("UPDATE users SET title_id = ? WHERE id = ?");
    $update->execute([$found, $old_custom["id"]]);
}

// all the titles, loaded once
$all_titles = [];
foreach ($pdo->query("SELECT * FROM titles ORDER BY min_points, id")->fetchAll() as $title_row) {
    $all_titles[$title_row["id"]] = $title_row;
}

// older versions of this site added 12 made up series, this removes them
// (only the ones that nobody wrote and nobody changed, so your own stories are safe)
$sample_titles = ["Moonlit Archivist", "Ashes of the Ninth Gate", "The Cat Who Kept the Library", "Tidebound Heir", "Paper Lanterns",
    "Neon Alley Blues", "The Last Orchard", "Ember and Ivy", "Skybound Postmen", "Dragon Tea House", "Little Comet's Big Night", "Clockwork Hearts"];
$marks = implode(",", array_fill(0, count($sample_titles), "?"));
$stmt = $pdo->prepare("SELECT id FROM series WHERE user_id IS NULL AND cover = '' AND title IN (" . $marks . ")");
$stmt->execute($sample_titles);
foreach ($stmt->fetchAll() as $old_sample) {
    delete_story($pdo, $old_sample["id"]);
}

// who is logged in
$user = false;
if (isset($_SESSION["user_id"])) {
    $stmt = $pdo->prepare("SELECT id, name, bio, avatar, role, name_style, title_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();
}

function clean($text) {
    return htmlspecialchars($text, ENT_QUOTES);
}

// save a picture that was uploaded in a form
// gives back two things: the new file name and a problem message (one of them is empty)
function upload_image($field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]["error"] == UPLOAD_ERR_NO_FILE) {
        return ["", ""];
    }
    return save_picture($_FILES[$field]);
}

// check one uploaded picture and save it in the uploads folder
function save_picture($file) {
    if ($file["error"] == UPLOAD_ERR_INI_SIZE || $file["error"] == UPLOAD_ERR_FORM_SIZE) {
        return ["", "That picture is bigger than the server allows (" . ini_get("upload_max_filesize") . "). Put the .htaccess file next to index.php, or raise upload_max_filesize in php.ini."];
    }
    if ($file["error"] != UPLOAD_ERR_OK) {
        return ["", "The upload did not work. Please try again."];
    }
    if ($file["size"] > 50 * 1024 * 1024) {
        return ["", "The picture is too big (50 MB max)."];
    }

    // every kind of picture that a browser can show
    $info = getimagesize($file["tmp_name"]);
    $allowed = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_WEBP => "webp", IMAGETYPE_BMP => "bmp"];
    if (defined("IMAGETYPE_AVIF")) {
        $allowed[IMAGETYPE_AVIF] = "avif";
    }
    if ($info === false || !isset($allowed[$info[2]])) {
        return ["", "That file is not a picture we can use. Try a JPG, PNG, GIF, WEBP, BMP or AVIF."];
    }

    // make sure the uploads folder is there and that the website is allowed to write in it
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0777);
    }
    if (is_dir(UPLOAD_DIR) && !is_writable(UPLOAD_DIR)) {
        @chmod(UPLOAD_DIR, 0777);
    }
    if (!is_dir(UPLOAD_DIR)) {
        return ["", "The site could not make the uploads folder. Make a folder called uploads inside " . __DIR__ . " yourself."];
    }
    if (!is_writable(UPLOAD_DIR)) {
        return ["", "The uploads folder (" . UPLOAD_DIR . ") is not allowed to be written in. Change its permissions (on Mac or Linux: chmod 777, on Windows: untick Read-only)."];
    }

    $name = bin2hex(random_bytes(8)) . "." . $allowed[$info[2]];
    if (!move_uploaded_file($file["tmp_name"], UPLOAD_DIR . $name)) {
        return ["", "The picture could not be saved in " . UPLOAD_DIR . " (check that this folder allows writing)."];
    }
    return [$name, ""];
}

// the same, but for a box that takes many pictures at once (name="pages[]")
// gives back the list of new file names and a problem message
function upload_many_images($field) {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]["name"])) {
        return [[], ""];
    }

    // put the pictures in one list
    $files = [];
    for ($i = 0; $i < count($_FILES[$field]["name"]); $i++) {
        if ($_FILES[$field]["error"][$i] == UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            "name" => $_FILES[$field]["name"][$i],
            "tmp_name" => $_FILES[$field]["tmp_name"][$i],
            "error" => $_FILES[$field]["error"][$i],
            "size" => $_FILES[$field]["size"][$i]
        ];
    }
    if (count($files) > 100) {
        return [[], "That is too many pages for one chapter (100 max)."];
    }
    // php only takes a limited number of files at once (max_file_uploads) and throws the rest away
    $limit = (int)ini_get("max_file_uploads");
    if ($limit > 0 && $limit < 100 && count($files) >= $limit) {
        return [[], "The server only takes " . $limit . " pictures at a time, so some pages may be lost. Put the .htaccess file next to index.php, or set max_file_uploads = 100 in php.ini, then restart Apache."];
    }

    // sort by file name, so page2.jpg comes before page10.jpg
    usort($files, function ($a, $b) {
        return strnatcasecmp($a["name"], $b["name"]);
    });

    $saved = [];
    foreach ($files as $number => $file) {
        $result = save_picture($file);
        if ($result[1] != "") {
            // something went wrong, so delete the pages that were already saved
            foreach ($saved as $old_name) {
                unlink(UPLOAD_DIR . $old_name);
            }
            return [[], "Page " . ($number + 1) . " (" . $file["name"] . "): " . $result[1]];
        }
        $saved[] = $result[0];
    }
    return [$saved, ""];
}

// profile picture, or a circle with the first letter of the name
function show_avatar($name, $avatar, $css_class) {
    if ($avatar != "") {
        echo '<img class="' . $css_class . '" src="uploads/' . clean($avatar) . '" alt="">';
    } else {
        echo '<span class="' . $css_class . ' avatar-letter">' . clean(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
    }
}

// one cover card
function book_card($s, $info, $rank = 0) {
    echo '<a class="book-card" href="index.php?page=series&id=' . $s["id"] . '">';
    if ($s["cover"] != "") {
        echo '<div class="book-cover" style="background-image: url(uploads/' . clean($s["cover"]) . ');">';
    } else {
        echo '<div class="book-cover" style="background: hsl(' . $s["hue"] . ', 70%, 60%);">';
    }
    if ($rank > 0) {
        echo '<span class="rank">' . $rank . '</span>';
    }
    if ($s["cover"] == "") {
        echo '<span class="book-type">' . clean($s["type"]) . '</span>';
        echo '<span class="book-title">' . clean($s["title"]) . '</span>';
    }
    echo '</div>';
    if ($s["cover"] != "") {
        echo '<p class="book-info"><b>' . clean($s["title"]) . '</b><br>' . clean($info) . '</p>';
    } else {
        echo '<p class="book-info">' . clean($info) . '</p>';
    }
    echo '</a>';
}


// the name of a member, with the special effect (fire, ice...) if the admin gave one
function show_name($name, $style) {
    global $name_styles;
    if ($style != "" && isset($name_styles[$style])) {
        echo '<span class="name-' . $style . '" data-text="' . clean($name) . '">' . clean($name) . '</span>';
    } else {
        echo clean($name);
    }
}

// the genres of a story as small tags
function genre_tags($genre) {
    if ($genre == "") {
        return;
    }
    foreach (explode(",", $genre) as $g) {
        echo '<span class="genre-tag">' . clean($g) . '</span>';
    }
}

// the genres that were ticked in a form (only genres from the list, no doubles)
function pick_genres($genres) {
    $picked = [];
    if (isset($_POST["genres"]) && is_array($_POST["genres"])) {
        foreach ($_POST["genres"] as $g) {
            if (is_string($g) && in_array($g, $genres) && !in_array($g, $picked)) {
                $picked[] = $g;
            }
        }
    }
    return $picked;
}

// the check boxes for choosing genres (script.js stops people at 5)
function genre_boxes($genres, $selected) {
    echo '<div class="genre-list" id="genre-list">';
    foreach ($genres as $g) {
        $checked = "";
        if (in_array($g, $selected)) {
            $checked = " checked";
        }
        echo '<label class="genre-box"><input type="checkbox" name="genres[]" value="' . clean($g) . '"' . $checked . '> ' . clean($g) . '</label>';
    }
    echo '</div>';
    echo '<p class="muted hint" id="genre-count">Choose 1 to 5 genres.</p>';
}

// the types this person is allowed to post (the admin can post everything)
function types_for($user, $current = "") {
    global $types, $member_types;
    if ($user && $user["role"] == "admin") {
        return $types;
    }
    $allowed = $member_types;
    // a story that already has another type keeps it
    if ($current != "" && !in_array($current, $allowed)) {
        $allowed[] = $current;
    }
    return $allowed;
}

// the writer of a story and the admin can edit it
function can_edit($user, $story) {
    if (!$user) {
        return false;
    }
    return $user["role"] == "admin" || $story["user_id"] == $user["id"];
}

// delete a picture from the uploads folder
function remove_file($name) {
    if ($name != "" && file_exists(UPLOAD_DIR . basename($name))) {
        unlink(UPLOAD_DIR . basename($name));
    }
}

// delete a story with its chapters, pictures, comments, ratings and so on
function delete_story($pdo, $id) {
    $stmt = $pdo->prepare("SELECT cover FROM series WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        remove_file($row["cover"]);
    }

    $stmt = $pdo->prepare("SELECT chapter_pages.file FROM chapter_pages
        JOIN chapters ON chapters.id = chapter_pages.chapter_id WHERE chapters.series_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $picture) {
        remove_file($picture["file"]);
    }
    $stmt = $pdo->prepare("DELETE chapter_pages FROM chapter_pages
        JOIN chapters ON chapters.id = chapter_pages.chapter_id WHERE chapters.series_id = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE comment_likes FROM comment_likes
        JOIN comments ON comments.id = comment_likes.comment_id WHERE comments.series_id = ?");
    $stmt->execute([$id]);

    $tables = ["chapters", "favourites", "history", "comments", "ratings", "chapter_views", "reactions"];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("DELETE FROM " . $table . " WHERE series_id = ?");
        $stmt->execute([$id]);
    }
    $stmt = $pdo->prepare("DELETE FROM series WHERE id = ?");
    $stmt->execute([$id]);
}


// the title next to a name: the title the admin gave, or "Admin", or the best title the member earned with points
function member_title($title_id, $points, $role) {
    global $all_titles;
    if ($title_id && isset($all_titles[$title_id])) {
        return $all_titles[$title_id];
    }
    if ($role == "admin") {
        return ["name" => "Admin", "style" => "admin"];
    }
    $best = null;
    foreach ($all_titles as $t) {
        if ($t["given_only"] == 0 && $t["min_points"] <= $points) {
            if ($best === null || $t["min_points"] >= $best["min_points"]) {
                $best = $t;
            }
        }
    }
    return $best;
}

// a title as a small animated badge
function show_badge($t) {
    if ($t === null) {
        return;
    }
    echo '<span class="rank-badge badge-' . clean($t["style"]) . '">' . clean($t["name"]) . '</span>';
}

// "5 min ago", "3 h ago", "2 d ago", and the date for older comments
function time_ago($mins, $date_text) {
    $mins = (int)$mins;
    if ($mins < 1) {
        return "just now";
    }
    if ($mins < 60) {
        return $mins . " min ago";
    }
    if ($mins < 1440) {
        return floor($mins / 60) . " h ago";
    }
    if ($mins < 10080) {
        return floor($mins / 1440) . " d ago";
    }
    return $date_text;
}

// the link back to the comments of a story (chapter 0) or of one chapter
function discussion_url($series_id, $chapter) {
    if ($chapter > 0) {
        return "index.php?page=read&id=" . $series_id . "&c=" . $chapter . "#comments";
    }
    return "index.php?page=series&id=" . $series_id . "#comments";
}

// delete a comment, its replies and their likes
function delete_comment($pdo, $id) {
    $ids = [$id];
    $stmt = $pdo->prepare("SELECT id FROM comments WHERE parent_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $reply) {
        $ids[] = $reply["id"];
    }
    foreach ($ids as $one) {
        $stmt = $pdo->prepare("DELETE FROM comment_likes WHERE comment_id = ?");
        $stmt->execute([$one]);
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$one]);
    }
}

// one comment card (the replies are shown inside it)
function show_comment($c, $series_id, $chapter, $liked, $kids, $is_reply, $user) {
    $can_change = ($user && ($user["role"] == "admin" || $user["id"] == $c["user_id"]));
    $class = "dcomment";
    if ($is_reply) {
        $class = "dcomment reply";
    }
    ?>
<div class="<?php echo $class; ?>" id="comment-<?php echo $c["id"]; ?>">
  <div class="dc-head">
    <a href="index.php?page=profile&id=<?php echo $c["user_id"]; ?>"><?php show_avatar($c["name"], $c["avatar"], "avatar-medium"); ?></a>
    <div class="dc-who">
      <a class="dc-name" href="index.php?page=profile&id=<?php echo $c["user_id"]; ?>"><?php show_name($c["name"], $c["name_style"]); ?></a>
      <?php show_badge(member_title($c["title_id"], $c["points"], $c["role"])); ?>
    </div>
    <span class="dc-date" title="<?php echo $c["date_text"]; ?>"><?php echo time_ago($c["mins"], $c["date_text"]); ?><?php if ($c["edited"]) { ?> (edited)<?php } ?></span>
    <?php if ($can_change) { ?>
      <details class="dc-menu">
        <summary>...</summary>
        <div class="dc-menu-box">
          <form method="post" action="index.php">
            <input type="hidden" name="action" value="edit_comment">
            <input type="hidden" name="comment_id" value="<?php echo $c["id"]; ?>">
            <textarea name="comment" rows="3" maxlength="1000" required><?php echo clean($c["body"]); ?></textarea>
            <button class="btn btn-outline small" type="submit">Save changes</button>
          </form>
          <form method="post" action="index.php" data-confirm="Delete this comment?">
            <input type="hidden" name="action" value="delete_comment">
            <input type="hidden" name="comment_id" value="<?php echo $c["id"]; ?>">
            <button class="dc-delete" type="submit">Delete</button>
          </form>
        </div>
      </details>
    <?php } ?>
    <button type="button" class="dc-collapse" title="Hide or show this comment">-</button>
  </div>

  <div class="dc-body"><?php echo nl2br(clean($c["body"])); ?></div>

  <div class="dc-actions">
    <?php if ($user) { ?>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="like_comment">
        <input type="hidden" name="comment_id" value="<?php echo $c["id"]; ?>">
        <input type="hidden" name="series_id" value="<?php echo $series_id; ?>">
        <input type="hidden" name="chapter_number" value="<?php echo $chapter; ?>">
        <button type="submit" class="dc-like <?php if (isset($liked[$c["id"]])) { echo 'liked'; } ?>">&hearts; <?php echo $c["likes"]; ?></button>
      </form>
    <?php } else { ?>
      <span class="dc-like">&hearts; <?php echo $c["likes"]; ?></span>
    <?php } ?>

    <?php if (!$is_reply) { ?>
      <?php if ($user) { ?>
        <details class="dc-reply">
          <summary>Reply</summary>
          <form method="post" action="index.php">
            <input type="hidden" name="action" value="comment">
            <input type="hidden" name="series_id" value="<?php echo $series_id; ?>">
            <input type="hidden" name="chapter_number" value="<?php echo $chapter; ?>">
            <input type="hidden" name="parent_id" value="<?php echo $c["id"]; ?>">
            <textarea name="comment" rows="2" maxlength="1000" placeholder="Write a reply..." required></textarea>
            <button class="btn btn-red small" type="submit">Reply</button>
          </form>
        </details>
      <?php } else { ?>
        <a href="index.php?page=login">Reply</a>
      <?php } ?>
    <?php } ?>

    <?php if (count($kids) > 0) { ?>
      <button type="button" class="dc-replies-toggle" data-count="<?php echo count($kids); ?>">Hide replies (<?php echo count($kids); ?>)</button>
    <?php } ?>
  </div>

  <?php if (count($kids) > 0) { ?>
    <div class="dc-replies">
      <?php foreach ($kids as $kid) { show_comment($kid, $series_id, $chapter, $liked, [], true, $user); } ?>
    </div>
  <?php } ?>
</div>
<?php
}

// the whole discussion: reactions, comment box, tabs, search and the comments
// $chapter is 0 for the comments of the whole story, or the number of a chapter
function show_discussion($series_id, $chapter, $user) {
    global $pdo, $emojis, $reaction_list, $all_titles;

    // the link of this page, so the tabs and the search stay on it
    $base = "index.php?page=series&id=" . $series_id;
    $page_word = "series";
    $what = "story";
    if ($chapter > 0) {
        $base = "index.php?page=read&id=" . $series_id . "&c=" . $chapter;
        $page_word = "read";
        $what = "chapter";
    }

    $sort = "newest";
    if (isset($_GET["sort"]) && in_array($_GET["sort"], ["newest", "top", "oldest"])) {
        $sort = $_GET["sort"];
    }
    $find = "";
    if (isset($_GET["find"]) && is_string($_GET["find"])) {
        $find = trim($_GET["find"]);
    }

    // how many comments there are
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE series_id = ? AND chapter_number = ?");
    $stmt->execute([$series_id, $chapter]);
    $total = $stmt->fetchColumn();

    // the reactions, and what this member picked
    $counts = [];
    $stmt = $pdo->prepare("SELECT reaction, COUNT(*) AS total FROM reactions WHERE series_id = ? AND chapter_number = ? GROUP BY reaction");
    $stmt->execute([$series_id, $chapter]);
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row["reaction"]] = $row["total"];
    }
    $my_reaction = "";
    $liked = [];
    if ($user) {
        $stmt = $pdo->prepare("SELECT reaction FROM reactions WHERE user_id = ? AND series_id = ? AND chapter_number = ?");
        $stmt->execute([$user["id"], $series_id, $chapter]);
        $found = $stmt->fetchColumn();
        if ($found) {
            $my_reaction = $found;
        }
        $stmt = $pdo->prepare("SELECT comment_id FROM comment_likes WHERE user_id = ?");
        $stmt->execute([$user["id"]]);
        foreach ($stmt->fetchAll() as $row) {
            $liked[$row["comment_id"]] = true;
        }
    }

    // the comments (newest, oldest, or the ones with the most likes)
    $order = "comments.id DESC";
    if ($sort == "oldest") {
        $order = "comments.id ASC";
    }
    if ($sort == "top") {
        $order = "likes DESC, comments.id DESC";
    }
    $sql = "SELECT comments.id, comments.parent_id, comments.body, DATE_FORMAT(comments.created_at, '%d/%m/%Y') AS date_text,
            TIMESTAMPDIFF(MINUTE, comments.created_at, NOW()) AS mins, comments.edited,
            users.id AS user_id, users.name, users.avatar, users.name_style, users.role, users.title_id,
            (SELECT COUNT(*) FROM comment_likes WHERE comment_likes.comment_id = comments.id) AS likes,
            (SELECT COUNT(*) FROM comments AS written WHERE written.user_id = users.id)
                + (SELECT COUNT(*) FROM history WHERE history.user_id = users.id) AS points
        FROM comments JOIN users ON users.id = comments.user_id
        WHERE comments.series_id = ? AND comments.chapter_number = ?";
    $values = [$series_id, $chapter];
    if ($find != "") {
        $sql .= " AND comments.body LIKE ?";
        $values[] = "%" . $find . "%";
    }
    $stmt = $pdo->prepare($sql . " ORDER BY " . $order . " LIMIT 300");
    $stmt->execute($values);
    $all = $stmt->fetchAll();

    // main comments, and the replies of each one (a search shows everything it finds as a list)
    $top = [];
    $replies = [];
    foreach ($all as $row) {
        if ($find != "" || $row["parent_id"] == 0) {
            $top[] = $row;
        } else {
            $replies[$row["parent_id"]][] = $row;
        }
    }
    foreach ($replies as $parent => $list) {
        usort($list, function ($a, $b) {
            return $a["id"] - $b["id"];
        });
        $replies[$parent] = $list;
    }

    // 15 comments at first, the "Show more" button shows 15 more
    $shown = 15;
    if (isset($_GET["shown"]) && is_numeric($_GET["shown"])) {
        $shown = max(15, min(300, (int)$_GET["shown"]));
    }
    $has_more = count($top) > $shown;
    $top = array_slice($top, 0, $shown);
    ?>
<div class="discussion" id="comments">
  <div class="discussion-top">
    <div>
      <p class="eyebrow">The reading room</p>
      <h2>Discussion <span class="count-badge"><?php echo $total; ?></span></h2>
    </div>
    <details class="rank-info">
      <summary>Reader ranks</summary>
      <div>
        <p>Your rank grows with the comments you write and the stories you read.</p>
        <ul>
          <?php foreach ($all_titles as $t) { ?>
            <?php if ($t["given_only"] == 0) { ?>
              <li><?php show_badge($t); ?> <?php echo $t["min_points"]; ?> points</li>
            <?php } ?>
          <?php } ?>
        </ul>
      </div>
    </details>
  </div>

  <div class="reactions-box">
    <p class="reaction-title">How was this <?php echo $what; ?>?</p>
    <p class="muted hint">One reaction. A thousand different feelings.</p>
    <form class="reactions" method="post" action="index.php">
      <input type="hidden" name="action" value="react">
      <input type="hidden" name="series_id" value="<?php echo $series_id; ?>">
      <input type="hidden" name="chapter_number" value="<?php echo $chapter; ?>">
      <?php foreach ($reaction_list as $key => $emoji) { ?>
        <button type="submit" name="reaction" value="<?php echo $key; ?>" class="reaction <?php if ($my_reaction == $key) { echo 'chosen'; } ?>" <?php if (!$user) { echo 'disabled'; } ?>>
          <span class="reaction-emoji"><?php echo $emoji; ?></span>
          <span class="reaction-count"><?php echo isset($counts[$key]) ? $counts[$key] : 0; ?></span>
        </button>
      <?php } ?>
    </form>
  </div>

  <div class="composer">
    <?php if ($user) { ?>
      <?php show_avatar($user["name"], $user["avatar"], "avatar-medium"); ?>
      <div>
        <b>Join the conversation</b>
        <p class="muted hint">Welcome, <?php show_name($user["name"], $user["name_style"]); ?></p>
      </div>
    <?php } else { ?>
      <span class="avatar-medium avatar-letter">R</span>
      <div>
        <b>Join the conversation</b>
        <p class="muted hint">Welcome, reader</p>
      </div>
    <?php } ?>
  </div>

  <?php if ($user) { ?>
    <form class="comment-form" method="post" action="index.php">
      <input type="hidden" name="action" value="comment">
      <input type="hidden" name="series_id" value="<?php echo $series_id; ?>">
      <input type="hidden" name="chapter_number" value="<?php echo $chapter; ?>">
      <div class="emoji-row">
        <?php foreach ($emojis as $emoji) { ?>
          <button type="button" class="emoji-button"><?php echo $emoji; ?></button>
        <?php } ?>
      </div>
      <textarea id="comment-box" name="comment" rows="3" maxlength="1000" placeholder="Write a comment..." required></textarea>
      <button class="btn btn-red small" type="submit">Post comment</button>
    </form>
  <?php } else { ?>
    <p class="muted"><a href="index.php?page=login">Sign in</a> or <a href="index.php?page=register">create an account</a> to join the discussion.</p>
  <?php } ?>

  <div class="dtabs">
    <div class="dtab-links">
      <a href="<?php echo $base; ?>&sort=newest#comments" class="<?php if ($sort == 'newest') { echo 'active'; } ?>">Newest</a>
      <a href="<?php echo $base; ?>&sort=top#comments" class="<?php if ($sort == 'top') { echo 'active'; } ?>">Top</a>
      <a href="<?php echo $base; ?>&sort=oldest#comments" class="<?php if ($sort == 'oldest') { echo 'active'; } ?>">Oldest</a>
    </div>
    <form class="find-form" method="get" action="index.php#comments">
      <input type="hidden" name="page" value="<?php echo $page_word; ?>">
      <input type="hidden" name="id" value="<?php echo $series_id; ?>">
      <?php if ($chapter > 0) { ?>
        <input type="hidden" name="c" value="<?php echo $chapter; ?>">
      <?php } ?>
      <input type="hidden" name="sort" value="<?php echo $sort; ?>">
      <input type="text" name="find" placeholder="Find a comment" value="<?php echo clean($find); ?>">
    </form>
  </div>

  <?php if (count($top) == 0) { ?>
    <p class="muted"><?php echo $find != "" ? "No comment found." : "No comments yet."; ?></p>
  <?php } ?>
  <?php
  foreach ($top as $row) {
      $kids = [];
      if (isset($replies[$row["id"]])) {
          $kids = $replies[$row["id"]];
      }
      show_comment($row, $series_id, $chapter, $liked, $kids, false, $user);
  }
  ?>
  <?php if ($has_more) { ?>
    <p class="center"><a class="btn btn-outline small" href="<?php echo $base; ?>&sort=<?php echo $sort; ?>&find=<?php echo urlencode($find); ?>&shown=<?php echo $shown + 15; ?>#comments">Show more comments</a></p>
  <?php } ?>
</div>
<?php
}


// which page, and what was submitted

$page = "about";
if (isset($_GET["page"])) {
    $page = $_GET["page"];
}
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = "";
    if (isset($_POST["action"])) {
        $action = $_POST["action"];
    }
    // if a picture is bigger than the php limit, php throws the whole form away
    if ($action == "" && isset($_SERVER["CONTENT_LENGTH"]) && $_SERVER["CONTENT_LENGTH"] > 0) {
        $error = "The upload was too big for the server. Put the .htaccess file next to index.php, or raise post_max_size in php.ini.";
    }

    if ($action == "logout") {
        unset($_SESSION["user_id"]);
        header("Location: index.php?page=library");
        exit;
    }

    if ($action == "register") {
        $page = "register";
        $name = trim($_POST["name"]);
        $email = strtolower(trim($_POST["email"]));
        $password = $_POST["password"];
        $birthday = $_POST["birthday"];

        if ($name == "" || $email == "" || $password == "" || $birthday == "") {
            $error = "Please fill in everything.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "That email is not valid.";
        } elseif (strlen($password) < 8) {
            $error = "The password must be at least 8 characters.";
        } elseif ($birthday > date("Y-m-d")) {
            $error = "The birthday cannot be in the future.";
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = "That email already has an account. Try logging in.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, birthday) VALUES (?, ?, ?, ?)");
                $insert->execute([$name, $email, $hash, $birthday]);
                $_SESSION["user_id"] = $pdo->lastInsertId();
                header("Location: index.php?page=library");
                exit;
            }
        }
    }

    if ($action == "login") {
        $page = "login";
        $email = strtolower(trim($_POST["email"]));
        $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $found = $stmt->fetch();

        if ($found && password_verify($_POST["password"], $found["password_hash"])) {
            $_SESSION["user_id"] = $found["id"];
            header("Location: index.php?page=library");
            exit;
        } else {
            $error = "Wrong email or password.";
        }
    }

    // only members can do these three
    if ($action == "favourite" && $user) {
        $series_id = (int)$_POST["series_id"];
        $check = $pdo->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND series_id = ?");
        $check->execute([$user["id"], $series_id]);
        if ($check->fetch()) {
            $delete = $pdo->prepare("DELETE FROM favourites WHERE user_id = ? AND series_id = ?");
            $delete->execute([$user["id"], $series_id]);
        } else {
            $insert = $pdo->prepare("INSERT INTO favourites (user_id, series_id) VALUES (?, ?)");
            $insert->execute([$user["id"], $series_id]);
        }
        header("Location: index.php?page=series&id=" . $series_id);
        exit;
    }

    if ($action == "comment" && $user) {
        $series_id = (int)$_POST["series_id"];
        $chapter_no = 0;
        if (isset($_POST["chapter_number"])) {
            $chapter_no = (int)$_POST["chapter_number"];
        }
        $parent = 0;
        if (isset($_POST["parent_id"])) {
            $parent = (int)$_POST["parent_id"];
        }
        $text = trim($_POST["comment"]);

        // a reply must answer a main comment of the same story and chapter
        $ok = true;
        if ($parent > 0) {
            $check = $pdo->prepare("SELECT id FROM comments WHERE id = ? AND series_id = ? AND chapter_number = ? AND parent_id = 0");
            $check->execute([$parent, $series_id, $chapter_no]);
            if (!$check->fetch()) {
                $ok = false;
            }
        }
        if ($ok && $text != "" && mb_strlen($text) <= 1000) {
            $insert = $pdo->prepare("INSERT INTO comments (series_id, chapter_number, parent_id, user_id, body) VALUES (?, ?, ?, ?, ?)");
            $insert->execute([$series_id, $chapter_no, $parent, $user["id"], $text]);
        }
        header("Location: " . discussion_url($series_id, $chapter_no));
        exit;
    }

    if ($action == "like_comment" && $user) {
        $comment_id = (int)$_POST["comment_id"];
        $series_id = (int)$_POST["series_id"];
        $chapter_no = (int)$_POST["chapter_number"];
        $check = $pdo->prepare("SELECT 1 FROM comment_likes WHERE user_id = ? AND comment_id = ?");
        $check->execute([$user["id"], $comment_id]);
        if ($check->fetch()) {
            $delete = $pdo->prepare("DELETE FROM comment_likes WHERE user_id = ? AND comment_id = ?");
            $delete->execute([$user["id"], $comment_id]);
        } else {
            $insert = $pdo->prepare("INSERT INTO comment_likes (user_id, comment_id) VALUES (?, ?)");
            $insert->execute([$user["id"], $comment_id]);
        }
        header("Location: " . discussion_url($series_id, $chapter_no));
        exit;
    }

    if ($action == "react" && $user) {
        $series_id = (int)$_POST["series_id"];
        $chapter_no = (int)$_POST["chapter_number"];
        $reaction = $_POST["reaction"];
        if (is_string($reaction) && isset($reaction_list[$reaction])) {
            $check = $pdo->prepare("SELECT reaction FROM reactions WHERE user_id = ? AND series_id = ? AND chapter_number = ?");
            $check->execute([$user["id"], $series_id, $chapter_no]);
            $old_reaction = $check->fetchColumn();
            if ($old_reaction == $reaction) {
                // pressing the same reaction again takes it back
                $delete = $pdo->prepare("DELETE FROM reactions WHERE user_id = ? AND series_id = ? AND chapter_number = ?");
                $delete->execute([$user["id"], $series_id, $chapter_no]);
            } else {
                $insert = $pdo->prepare("INSERT INTO reactions (user_id, series_id, chapter_number, reaction) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE reaction = ?");
                $insert->execute([$user["id"], $series_id, $chapter_no, $reaction, $reaction]);
            }
        }
        header("Location: " . discussion_url($series_id, $chapter_no));
        exit;
    }

    if ($action == "edit_comment" && $user) {
        $comment_id = (int)$_POST["comment_id"];
        $text = trim($_POST["comment"]);
        $stmt = $pdo->prepare("SELECT * FROM comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $row = $stmt->fetch();
        if ($row && ($user["role"] == "admin" || $row["user_id"] == $user["id"])) {
            if ($text != "" && mb_strlen($text) <= 1000) {
                $update = $pdo->prepare("UPDATE comments SET body = ?, edited = 1 WHERE id = ?");
                $update->execute([$text, $comment_id]);
            }
            header("Location: " . discussion_url($row["series_id"], $row["chapter_number"]));
            exit;
        }
        header("Location: index.php?page=library");
        exit;
    }

    if ($action == "delete_comment" && $user) {
        $comment_id = (int)$_POST["comment_id"];
        $stmt = $pdo->prepare("SELECT * FROM comments WHERE id = ?");
        $stmt->execute([$comment_id]);
        $row = $stmt->fetch();
        if ($row && ($user["role"] == "admin" || $row["user_id"] == $user["id"])) {
            delete_comment($pdo, $comment_id);
            header("Location: " . discussion_url($row["series_id"], $row["chapter_number"]));
            exit;
        }
        header("Location: index.php?page=library");
        exit;
    }

    if ($action == "clear_history" && $user) {
        $delete = $pdo->prepare("DELETE FROM history WHERE user_id = ?");
        $delete->execute([$user["id"]]);
        header("Location: index.php?page=me&tab=history");
        exit;
    }

    if ($action == "save_profile" && $user) {
        $page = "profile";

        // the admin can edit the profile of any member, everybody else only their own
        $target_id = $user["id"];
        if ($user["role"] == "admin" && isset($_POST["user_id"])) {
            $target_id = (int)$_POST["user_id"];
        }
        $stmt = $pdo->prepare("SELECT id, avatar FROM users WHERE id = ?");
        $stmt->execute([$target_id]);
        $target = $stmt->fetch();
        if (!$target) {
            header("Location: index.php?page=library");
            exit;
        }

        $name = trim($_POST["name"]);
        $bio = trim($_POST["bio"]);

        if ($name == "") {
            $error = "The name cannot be empty.";
        } elseif (strlen($name) > 60) {
            $error = "The name is too long.";
        } elseif (strlen($bio) > 300) {
            $error = "The bio is too long (300 letters max).";
        } else {
            $result = upload_image("photo");
            if ($result[1] != "") {
                $error = $result[1];
            } else {
                if ($result[0] != "") {
                    // new photo: delete the old one and save the new file name
                    remove_file($target["avatar"]);
                    $update = $pdo->prepare("UPDATE users SET name = ?, bio = ?, avatar = ? WHERE id = ?");
                    $update->execute([$name, $bio, $result[0], $target["id"]]);
                } else {
                    $update = $pdo->prepare("UPDATE users SET name = ?, bio = ? WHERE id = ?");
                    $update->execute([$name, $bio, $target["id"]]);
                }
                header("Location: index.php?page=profile&id=" . $target["id"] . "&saved=1");
                exit;
            }
        }
    }

    if ($action == "rate" && $user) {
        $series_id = (int)$_POST["series_id"];
        $stars = (int)$_POST["stars"];
        if ($stars >= 1 && $stars <= 5) {
            $insert = $pdo->prepare("INSERT INTO ratings (user_id, series_id, stars) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE stars = ?");
            $insert->execute([$user["id"], $series_id, $stars, $stars]);
        }
        header("Location: index.php?page=series&id=" . $series_id . "#rating");
        exit;
    }

    if ($action == "publish_story" && $user) {
        $page = "write";
        $story_title = trim($_POST["title"]);
        $story_type = $_POST["type"];
        $picked = pick_genres($genres);
        $summary = trim($_POST["summary"]);

        // the admin types the name of the real author, the admin is the uploader
        $author_name = "";
        if ($user["role"] == "admin" && isset($_POST["author_name"]) && is_string($_POST["author_name"])) {
            $author_name = mb_substr(trim($_POST["author_name"]), 0, 100);
        }

        if ($story_title == "" || $summary == "") {
            $error = "Please write a name and a bio for your story.";
        } elseif (strlen($story_title) > 120) {
            $error = "The name is too long (120 letters max).";
        } elseif (strlen($summary) > 300) {
            $error = "The bio is too long (300 letters max).";
        } elseif (!in_array($story_type, types_for($user))) {
            $error = "Please choose a type.";
        } elseif (count($picked) < 1 || count($picked) > 5) {
            $error = "Please choose 1 to 5 genres.";
        } else {
            $result = upload_image("cover");
            if ($result[1] != "") {
                $error = $result[1];
            } else {
                // up to 100 pictures can be added at the same time, they become chapter 1
                $pages = upload_many_images("pages");
                if ($pages[1] != "") {
                    remove_file($result[0]);
                    $error = $pages[1];
                } else {
                    $chapter_count = 0;
                    if (count($pages[0]) > 0) {
                        $chapter_count = 1;
                    }
                    $insert = $pdo->prepare("INSERT INTO series (title, type, status, genre, cover, hue, chapters, popularity, summary, updated_at, user_id, author_name)
                        VALUES (?, ?, 'Ongoing', ?, ?, ?, ?, 0, ?, NOW(), ?, ?)");
                    $insert->execute([$story_title, $story_type, implode(",", $picked), $result[0], rand(0, 359), $chapter_count, $summary, $user["id"], $author_name]);
                    $new_id = $pdo->lastInsertId();

                    if ($chapter_count == 1) {
                        $insert = $pdo->prepare("INSERT INTO chapters (series_id, chapter_number, title, body) VALUES (?, 1, '', '')");
                        $insert->execute([$new_id]);
                        $chapter_id = $pdo->lastInsertId();
                        $insert_page = $pdo->prepare("INSERT INTO chapter_pages (chapter_id, page_number, file) VALUES (?, ?, ?)");
                        foreach ($pages[0] as $i => $file_name) {
                            $insert_page->execute([$chapter_id, $i + 1, $file_name]);
                        }
                    }
                    header("Location: index.php?page=series&id=" . $new_id);
                    exit;
                }
            }
        }
    }

    if ($action == "add_chapter" && $user) {
        $series_id = (int)$_POST["series_id"];
        $chapter_title = trim($_POST["chapter_title"]);
        $text = trim($_POST["chapter_text"]);

        // only the writer of the story and the admin can add chapters
        $stmt = $pdo->prepare("SELECT id, chapters, type, user_id FROM series WHERE id = ?");
        $stmt->execute([$series_id]);
        $mine = $stmt->fetch();
        if (!$mine || !can_edit($user, $mine)) {
            header("Location: index.php?page=library");
            exit;
        }

        $page = "write_chapter";
        if (strlen($chapter_title) > 120) {
            $error = "The chapter title is too long.";
        } elseif (strlen($text) > 60000) {
            $error = "This chapter is too long. Split it in two.";
        } else {
            $result = upload_many_images("pages");
            if ($result[1] != "") {
                $error = $result[1];
            } elseif ($text == "" && count($result[0]) == 0) {
                $error = "The chapter is empty. Write the text (or upload pages for comics).";
            } else {
                $number = $mine["chapters"] + 1;
                $insert = $pdo->prepare("INSERT INTO chapters (series_id, chapter_number, title, body) VALUES (?, ?, ?, ?)");
                $insert->execute([$series_id, $number, $chapter_title, $text]);
                $chapter_id = $pdo->lastInsertId();

                // save the pictures in the order they were sorted
                $insert_page = $pdo->prepare("INSERT INTO chapter_pages (chapter_id, page_number, file) VALUES (?, ?, ?)");
                foreach ($result[0] as $i => $file_name) {
                    $insert_page->execute([$chapter_id, $i + 1, $file_name]);
                }

                $update = $pdo->prepare("UPDATE series SET chapters = ?, updated_at = NOW() WHERE id = ?");
                $update->execute([$number, $series_id]);
                header("Location: index.php?page=series&id=" . $series_id);
                exit;
            }
        }
    }

    if ($action == "edit_story" && $user) {
        $series_id = (int)$_POST["series_id"];
        $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
        $stmt->execute([$series_id]);
        $old_story = $stmt->fetch();
        if (!$old_story || !can_edit($user, $old_story)) {
            header("Location: index.php?page=library");
            exit;
        }

        $page = "edit_story";
        $story_title = trim($_POST["title"]);
        $story_type = $_POST["type"];
        $status = $_POST["status"];
        $summary = trim($_POST["summary"]);
        $picked = pick_genres($genres);
        $new_author_name = $old_story["author_name"];
        if ($user["role"] == "admin" && isset($_POST["author_name"]) && is_string($_POST["author_name"])) {
            $new_author_name = mb_substr(trim($_POST["author_name"]), 0, 100);
        }

        if ($story_title == "" || $summary == "") {
            $error = "Please write a name and a bio for your story.";
        } elseif (strlen($story_title) > 120) {
            $error = "The name is too long (120 letters max).";
        } elseif (strlen($summary) > 300) {
            $error = "The bio is too long (300 letters max).";
        } elseif (!in_array($story_type, types_for($user, $old_story["type"]))) {
            $error = "Please choose a type.";
        } elseif (!in_array($status, $statuses)) {
            $error = "Please choose a status.";
        } elseif (count($picked) < 1 || count($picked) > 5) {
            $error = "Please choose 1 to 5 genres.";
        } else {
            $result = upload_image("cover");
            if ($result[1] != "") {
                $error = $result[1];
            } else {
                $cover = $old_story["cover"];
                if ($result[0] != "") {
                    // a new cover: delete the old picture
                    remove_file($old_story["cover"]);
                    $cover = $result[0];
                } elseif (isset($_POST["remove_cover"])) {
                    remove_file($old_story["cover"]);
                    $cover = "";
                }
                // only the admin can change who the story is written by
                $new_author = $old_story["user_id"];
                if ($user["role"] == "admin" && isset($_POST["author_id"])) {
                    $new_author = (int)$_POST["author_id"];
                    if ($new_author == 0) {
                        $new_author = null;
                    }
                }
                $update = $pdo->prepare("UPDATE series SET title = ?, type = ?, status = ?, genre = ?, cover = ?, summary = ?, user_id = ?, author_name = ? WHERE id = ?");
                $update->execute([$story_title, $story_type, $status, implode(",", $picked), $cover, $summary, $new_author, $new_author_name, $series_id]);
                header("Location: index.php?page=series&id=" . $series_id);
                exit;
            }
        }
    }

    if ($action == "delete_story" && $user) {
        $series_id = (int)$_POST["series_id"];
        $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
        $stmt->execute([$series_id]);
        $old_story = $stmt->fetch();
        if ($old_story && can_edit($user, $old_story)) {
            delete_story($pdo, $series_id);
        }
        header("Location: index.php?page=library");
        exit;
    }

    if ($action == "edit_chapter" && $user) {
        $series_id = (int)$_POST["series_id"];
        $number = (int)$_POST["chapter_number"];

        $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
        $stmt->execute([$series_id]);
        $story_row = $stmt->fetch();
        if (!$story_row || !can_edit($user, $story_row)) {
            header("Location: index.php?page=library");
            exit;
        }
        $stmt = $pdo->prepare("SELECT * FROM chapters WHERE series_id = ? AND chapter_number = ?");
        $stmt->execute([$series_id, $number]);
        $chapter_row = $stmt->fetch();
        if (!$chapter_row) {
            header("Location: index.php?page=series&id=" . $series_id);
            exit;
        }

        $page = "edit_chapter";
        $chapter_title = trim($_POST["chapter_title"]);
        $text = trim($_POST["chapter_text"]);

        // the pages that stay, and the pages that were ticked to be removed
        $ticked = [];
        if (isset($_POST["remove_pages"]) && is_array($_POST["remove_pages"])) {
            $ticked = $_POST["remove_pages"];
        }
        $stmt = $pdo->prepare("SELECT id, file FROM chapter_pages WHERE chapter_id = ? ORDER BY page_number");
        $stmt->execute([$chapter_row["id"]]);
        $keep = [];
        $remove = [];
        foreach ($stmt->fetchAll() as $old_page) {
            if (in_array($old_page["id"], $ticked)) {
                $remove[] = $old_page;
            } else {
                $keep[] = $old_page;
            }
        }

        if (strlen($chapter_title) > 120) {
            $error = "The chapter title is too long.";
        } elseif (strlen($text) > 60000) {
            $error = "This chapter is too long. Split it in two.";
        } else {
            $result = upload_many_images("pages");
            if ($result[1] != "") {
                $error = $result[1];
            } elseif (count($keep) + count($result[0]) > 100) {
                foreach ($result[0] as $new_file) {
                    remove_file($new_file);
                }
                $error = "A chapter can have 100 pages at most.";
            } elseif ($text == "" && count($keep) + count($result[0]) == 0) {
                $error = "A chapter needs some pages or some text.";
            } else {
                $update = $pdo->prepare("UPDATE chapters SET title = ?, body = ? WHERE id = ?");
                $update->execute([$chapter_title, $text, $chapter_row["id"]]);

                // delete the pages that were ticked
                foreach ($remove as $old_page) {
                    $delete = $pdo->prepare("DELETE FROM chapter_pages WHERE id = ?");
                    $delete->execute([$old_page["id"]]);
                    remove_file($old_page["file"]);
                }

                // number the pages that stay again, then add the new pages at the end
                $position = 1;
                $renumber = $pdo->prepare("UPDATE chapter_pages SET page_number = ? WHERE id = ?");
                foreach ($keep as $old_page) {
                    $renumber->execute([$position, $old_page["id"]]);
                    $position++;
                }
                $insert_page = $pdo->prepare("INSERT INTO chapter_pages (chapter_id, page_number, file) VALUES (?, ?, ?)");
                foreach ($result[0] as $file_name) {
                    $insert_page->execute([$chapter_row["id"], $position, $file_name]);
                    $position++;
                }

                header("Location: index.php?page=read&id=" . $series_id . "&c=" . $number);
                exit;
            }
        }
    }

    // the admin panel buttons (only the admin can do these)
    if ($user && $user["role"] == "admin") {
        if ($action == "admin_style") {
            $target = (int)$_POST["user_id"];
            $style = $_POST["name_style"];
            if ($style == "" || isset($name_styles[$style])) {
                $update = $pdo->prepare("UPDATE users SET name_style = ? WHERE id = ?");
                $update->execute([$style, $target]);
            }
            header("Location: index.php?page=admin&tab=users");
            exit;
        }

        // give a title to a member (0 takes the given title away)
        if ($action == "admin_give_title") {
            $target = (int)$_POST["user_id"];
            $title_id = (int)$_POST["title_id"];
            if ($title_id == 0 || isset($all_titles[$title_id])) {
                $new_value = null;
                if ($title_id > 0) {
                    $new_value = $title_id;
                }
                $update = $pdo->prepare("UPDATE users SET title_id = ? WHERE id = ?");
                $update->execute([$new_value, $target]);
            }
            header("Location: index.php?page=admin&tab=users");
            exit;
        }

        // make a new title, or change a title (name, points, look)
        if ($action == "admin_title_create" || $action == "admin_title_save") {
            $title_name = "";
            if (isset($_POST["title_name"]) && is_string($_POST["title_name"])) {
                $title_name = mb_substr(trim($_POST["title_name"]), 0, 30);
            }
            $points = 0;
            if (isset($_POST["min_points"])) {
                $points = max(0, (int)$_POST["min_points"]);
            }
            $style = "";
            if (isset($_POST["style"]) && is_string($_POST["style"])) {
                $style = $_POST["style"];
            }
            $given_only = 0;
            if (isset($_POST["given_only"])) {
                $given_only = 1;
            }
            if ($title_name != "" && isset($badge_styles[$style])) {
                if ($action == "admin_title_create") {
                    $insert = $pdo->prepare("INSERT INTO titles (name, min_points, given_only, style) VALUES (?, ?, ?, ?)");
                    $insert->execute([$title_name, $points, $given_only, $style]);
                } else {
                    $update = $pdo->prepare("UPDATE titles SET name = ?, min_points = ?, given_only = ?, style = ? WHERE id = ?");
                    $update->execute([$title_name, $points, $given_only, $style, (int)$_POST["title_id"]]);
                }
            }
            header("Location: index.php?page=admin&tab=titles");
            exit;
        }

        if ($action == "admin_title_delete") {
            $title_id = (int)$_POST["title_id"];
            $update = $pdo->prepare("UPDATE users SET title_id = NULL WHERE title_id = ?");
            $update->execute([$title_id]);
            $delete = $pdo->prepare("DELETE FROM titles WHERE id = ?");
            $delete->execute([$title_id]);
            header("Location: index.php?page=admin&tab=titles");
            exit;
        }

        if ($action == "admin_role") {
            $target = (int)$_POST["user_id"];
            $role = $_POST["role"];
            // the admin cannot change their own role, so the site always has an admin
            if (($role == "admin" || $role == "user") && $target != $user["id"]) {
                $update = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $update->execute([$role, $target]);
            }
            header("Location: index.php?page=admin&tab=users");
            exit;
        }

        if ($action == "admin_delete_story") {
            delete_story($pdo, (int)$_POST["series_id"]);
            header("Location: index.php?page=admin&tab=stories");
            exit;
        }

        if ($action == "admin_edit_comment") {
            $text = trim($_POST["comment"]);
            if ($text != "") {
                $update = $pdo->prepare("UPDATE comments SET body = ? WHERE id = ?");
                $update->execute([$text, (int)$_POST["comment_id"]]);
            }
            header("Location: index.php?page=admin&tab=comments");
            exit;
        }

        if ($action == "admin_delete_comment") {
            delete_comment($pdo, (int)$_POST["comment_id"]);
            header("Location: index.php?page=admin&tab=comments");
            exit;
        }
    }
}


// get the data the page needs

$title = "AndyScans - Free library for novels, stories, manga and more";
$body_data = "";

if ($page == "library") {
    $title = "Library - AndyScans";
    $q = "";
    $type = "";
    if (isset($_GET["q"]) && is_string($_GET["q"])) {
        $q = trim($_GET["q"]);
    }
    if (isset($_GET["type"]) && is_string($_GET["type"])) {
        $type = $_GET["type"];
    }

    if ($q != "" || $type != "") {
        $sql = "SELECT * FROM series WHERE (title LIKE ? OR author_name LIKE ?)";
        $values = ["%" . $q . "%", "%" . $q . "%"];
        if ($type != "") {
            $sql = $sql . " AND type = ?";
            $values[] = $type;
        }
        $stmt = $pdo->prepare($sql . " ORDER BY popularity DESC");
        $stmt->execute($values);
        $results = $stmt->fetchAll();
    } else {
        // trending = the starting popularity + 25 points for every chapter opened in the last 7 days
        $trending = $pdo->query("SELECT series.*, (series.popularity + 25 * COUNT(chapter_views.id)) AS score
            FROM series
            LEFT JOIN chapter_views ON chapter_views.series_id = series.id AND chapter_views.read_at > (NOW() - INTERVAL 7 DAY)
            GROUP BY series.id
            ORDER BY score DESC
            LIMIT 6")->fetchAll();
        $latest = $pdo->query("SELECT * FROM series ORDER BY updated_at DESC LIMIT 12")->fetchAll();
    }
}

if ($page == "series" || $page == "read") {
    $id = 0;
    if (isset($_GET["id"])) {
        $id = (int)$_GET["id"];
    }
    $stmt = $pdo->prepare("SELECT series.*, users.name AS author, users.name_style AS author_style FROM series
        LEFT JOIN users ON users.id = series.user_id WHERE series.id = ?");
    $stmt->execute([$id]);
    $s = $stmt->fetch();
    if (!$s) {
        header("Location: index.php?page=library");
        exit;
    }
    $total = $s["chapters"];
}

if ($page == "series") {
    $title = $s["title"] . " - AndyScans";
    $body_data = 'data-page="series" data-series-id="' . $id . '"';

    $is_fav = false;
    $last_read = 0;
    if ($user) {
        $stmt = $pdo->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND series_id = ?");
        $stmt->execute([$user["id"], $id]);
        if ($stmt->fetch()) {
            $is_fav = true;
        }
        $stmt = $pdo->prepare("SELECT chapter FROM history WHERE user_id = ? AND series_id = ?");
        $stmt->execute([$user["id"], $id]);
        $row = $stmt->fetch();
        if ($row) {
            $last_read = $row["chapter"];
        }
    }

    // the average rating and the rating of this member
    $stmt = $pdo->prepare("SELECT AVG(stars) AS average, COUNT(*) AS total FROM ratings WHERE series_id = ?");
    $stmt->execute([$id]);
    $rating = $stmt->fetch();
    $my_rating = 0;
    if ($user) {
        $stmt = $pdo->prepare("SELECT stars FROM ratings WHERE user_id = ? AND series_id = ?");
        $stmt->execute([$user["id"], $id]);
        $row = $stmt->fetch();
        if ($row) {
            $my_rating = $row["stars"];
        }
    }

    // stories written on the site have chapter titles and an author
    $chapter_titles = [];
    $stmt = $pdo->prepare("SELECT chapter_number, title FROM chapters WHERE series_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $row) {
        $chapter_titles[$row["chapter_number"]] = $row["title"];
    }
}

if ($page == "read") {
    // a story with no chapters yet has nothing to read
    if ($total == 0) {
        header("Location: index.php?page=series&id=" . $id);
        exit;
    }
    $c = 1;
    if (isset($_GET["c"])) {
        $c = (int)$_GET["c"];
    }
    if ($c < 1) {
        $c = 1;
    }
    if ($c > $total) {
        $c = $total;
    }
    // stories written on the site have their text in the chapters table
    $chapter = false;
    $chapter_pictures = [];
    $stmt = $pdo->prepare("SELECT id, title, body FROM chapters WHERE series_id = ? AND chapter_number = ?");
    $stmt->execute([$id, $c]);
    $chapter = $stmt->fetch();
    if ($chapter) {
        $stmt = $pdo->prepare("SELECT file FROM chapter_pages WHERE chapter_id = ? ORDER BY page_number");
        $stmt->execute([$chapter["id"]]);
        $chapter_pictures = $stmt->fetchAll();
    }

    $title = "Chapter " . $c . " - " . $s["title"];
    $body_data = 'data-page="read" data-series-id="' . $id . '" data-title="' . clean($s["title"]) . '" data-type="' . clean($s["type"])
        . '" data-hue="' . $s["hue"] . '" data-cover="' . clean($s["cover"]) . '" data-chapter="' . $c . '"';

    // count the read for trending
    $stmt = $pdo->prepare("INSERT INTO chapter_views (series_id) VALUES (?)");
    $stmt->execute([$id]);

    // members: save it in their history (guests are saved in the browser by script.js)
    if ($user) {
        $stmt = $pdo->prepare("INSERT INTO history (user_id, series_id, chapter) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE chapter = ?, read_at = NOW()");
        $stmt->execute([$user["id"], $id, $c, $c]);
    }
}

if ($page == "me") {
    $title = "My Library - AndyScans";
    $body_data = 'data-page="me"';
    $tab = "history";
    if ($user) {
        $tab = "favourites";
    }
    if (isset($_GET["tab"]) && in_array($_GET["tab"], ["favourites", "history", "comments"])) {
        $tab = $_GET["tab"];
    }

    $rows = [];
    if ($user && $tab == "favourites") {
        $stmt = $pdo->prepare("SELECT series.* FROM favourites JOIN series ON series.id = favourites.series_id
            WHERE favourites.user_id = ? ORDER BY favourites.created_at DESC");
        $stmt->execute([$user["id"]]);
        $rows = $stmt->fetchAll();
    }
    if ($user && $tab == "history") {
        $stmt = $pdo->prepare("SELECT series.*, history.chapter AS last_chapter FROM history JOIN series ON series.id = history.series_id
            WHERE history.user_id = ? ORDER BY history.read_at DESC");
        $stmt->execute([$user["id"]]);
        $rows = $stmt->fetchAll();
    }
    if ($user && $tab == "comments") {
        $stmt = $pdo->prepare("SELECT comments.body, comments.created_at, series.id AS series_id, series.title
            FROM comments JOIN series ON series.id = comments.series_id
            WHERE comments.user_id = ? ORDER BY comments.id DESC");
        $stmt->execute([$user["id"]]);
        $rows = $stmt->fetchAll();
    }
}

if ($page == "profile") {
    // ?page=profile is your own profile, ?page=profile&id=5 is somebody else's
    $profile_id = 0;
    if (isset($_GET["id"])) {
        $profile_id = (int)$_GET["id"];
    } elseif ($user) {
        $profile_id = $user["id"];
    }
    if ($profile_id == 0) {
        header("Location: index.php?page=login");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, name, bio, avatar, role, name_style, title_id FROM users WHERE id = ?");
    $stmt->execute([$profile_id]);
    $owner = $stmt->fetch();
    if (!$owner) {
        header("Location: index.php?page=library");
        exit;
    }
    $is_me = ($user && $user["id"] == $owner["id"]);
    $can_edit_profile = ($is_me || ($user && $user["role"] == "admin"));

    // the points of the member decide the title they earned
    $stmt = $pdo->prepare("SELECT (SELECT COUNT(*) FROM comments WHERE user_id = ?) + (SELECT COUNT(*) FROM history WHERE user_id = ?)");
    $stmt->execute([$owner["id"], $owner["id"]]);
    $owner_points = $stmt->fetchColumn();
    $title = $owner["name"] . " - AndyScans";

    // the email is only loaded when you look at your own profile
    $my_email = "";
    if ($is_me) {
        $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$user["id"]]);
        $my_email = $stmt->fetchColumn();
    }

    $tab = "favourites";
    if (isset($_GET["tab"])) {
        if ($_GET["tab"] == "stories") {
            $tab = "stories";
        }
        if ($_GET["tab"] == "settings" && $can_edit_profile) {
            $tab = "settings";
        }
    }

    $stmt = $pdo->prepare("SELECT series.* FROM favourites JOIN series ON series.id = favourites.series_id
        WHERE favourites.user_id = ? ORDER BY favourites.created_at DESC");
    $stmt->execute([$owner["id"]]);
    $their_favourites = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM series WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$owner["id"]]);
    $their_stories = $stmt->fetchAll();

    // the edit boxes show what was typed if the form had a problem
    $form_name = $owner["name"];
    $form_bio = $owner["bio"];
    if ($can_edit_profile && isset($_POST["name"]) && isset($_POST["bio"])) {
        $form_name = $_POST["name"];
        $form_bio = $_POST["bio"];
    }
}

if ($page == "write") {
    if (!$user) {
        header("Location: index.php?page=login");
        exit;
    }
    $title = "Write a story - AndyScans";
}

if ($page == "write_chapter") {
    if (!$user) {
        header("Location: index.php?page=login");
        exit;
    }
    $id = 0;
    if (isset($_GET["id"])) {
        $id = (int)$_GET["id"];
    }
    $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
    $stmt->execute([$id]);
    $story = $stmt->fetch();
    if (!$story || !can_edit($user, $story)) {
        header("Location: index.php?page=library");
        exit;
    }
    $title = "Add a chapter - AndyScans";
}

if ($page == "edit_story") {
    $id = 0;
    if (isset($_GET["id"])) {
        $id = (int)$_GET["id"];
    }
    $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
    $stmt->execute([$id]);
    $story = $stmt->fetch();
    if (!$story || !can_edit($user, $story)) {
        header("Location: index.php?page=library");
        exit;
    }
    $title = "Edit story - AndyScans";

    // the boxes show what was typed if the form had a problem
    $f_title = $story["title"];
    $f_summary = $story["summary"];
    $f_type = $story["type"];
    $f_status = $story["status"];
    $f_author = (int)$story["user_id"];
    $f_author_name = $story["author_name"];
    $f_genres = [];
    if ($story["genre"] != "") {
        $f_genres = explode(",", $story["genre"]);
    }

    // the admin can pick who the story is written by
    $all_members = [];
    if ($user && $user["role"] == "admin") {
        $stmt = $pdo->query("SELECT id, name FROM users ORDER BY name LIMIT 500");
        $all_members = $stmt->fetchAll();
    }
    if (isset($_POST["title"]) && isset($_POST["summary"])) {
        if (isset($_POST["author_id"])) {
            $f_author = (int)$_POST["author_id"];
        }
        if (isset($_POST["author_name"]) && is_string($_POST["author_name"])) {
            $f_author_name = $_POST["author_name"];
        }
        $f_title = $_POST["title"];
        $f_summary = $_POST["summary"];
        $f_type = $_POST["type"];
        $f_status = $_POST["status"];
        $f_genres = pick_genres($genres);
    }
}

if ($page == "edit_chapter") {
    $id = 0;
    if (isset($_GET["id"])) {
        $id = (int)$_GET["id"];
    }
    $c = 1;
    if (isset($_GET["c"])) {
        $c = (int)$_GET["c"];
    }
    $stmt = $pdo->prepare("SELECT * FROM series WHERE id = ?");
    $stmt->execute([$id]);
    $story = $stmt->fetch();
    if (!$story || !can_edit($user, $story)) {
        header("Location: index.php?page=library");
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM chapters WHERE series_id = ? AND chapter_number = ?");
    $stmt->execute([$id, $c]);
    $edit_chapter = $stmt->fetch();
    if (!$edit_chapter) {
        header("Location: index.php?page=series&id=" . $id);
        exit;
    }
    $stmt = $pdo->prepare("SELECT id, file FROM chapter_pages WHERE chapter_id = ? ORDER BY page_number");
    $stmt->execute([$edit_chapter["id"]]);
    $edit_pages = $stmt->fetchAll();
    $title = "Edit chapter - AndyScans";

    $f_title = $edit_chapter["title"];
    $f_text = $edit_chapter["body"];
    if (isset($_POST["chapter_title"]) && isset($_POST["chapter_text"])) {
        $f_title = $_POST["chapter_title"];
        $f_text = $_POST["chapter_text"];
    }
}

if ($page == "admin") {
    if (!$user || $user["role"] != "admin") {
        header("Location: index.php?page=library");
        exit;
    }
    $title = "Admin - AndyScans";
    $tab = "users";
    if (isset($_GET["tab"]) && in_array($_GET["tab"], ["users", "stories", "comments", "titles"])) {
        $tab = $_GET["tab"];
    }
    $q = "";
    if (isset($_GET["q"]) && is_string($_GET["q"])) {
        $q = trim($_GET["q"]);
    }

    if ($tab == "users") {
        $stmt = $pdo->prepare("SELECT id, name, avatar, role, name_style, title_id FROM users WHERE name LIKE ? ORDER BY id LIMIT 100");
        $stmt->execute(["%" . $q . "%"]);
    } elseif ($tab == "stories") {
        $stmt = $pdo->prepare("SELECT series.id, series.title, series.type, users.name AS author FROM series
            LEFT JOIN users ON users.id = series.user_id ORDER BY series.id DESC LIMIT 200");
        $stmt->execute();
    } elseif ($tab == "comments") {
        $stmt = $pdo->prepare("SELECT comments.id, comments.body, users.name, series.title FROM comments
            JOIN users ON users.id = comments.user_id JOIN series ON series.id = comments.series_id
            ORDER BY comments.id DESC LIMIT 50");
        $stmt->execute();
    }
    $rows = [];
    if ($tab != "titles") {
        $rows = $stmt->fetchAll();
    }
}

if ($page == "register") {
    $title = "Register - AndyScans";
}
if ($page == "login") {
    $title = "Log in - AndyScans";
}
if (($page == "register" || $page == "login") && $user) {
    header("Location: index.php?page=library");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo clean($title); ?></title>
<link rel="icon" href="image/logo.jpg">
<link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . "/styles.css"); ?>">
</head>
<body data-guest="<?php echo $user ? 'no' : 'yes'; ?>" <?php echo $body_data; ?>>

<div class="header">
  <div class="container top-bar">
    <a class="logo" href="index.php?page=library"><img src="image/logo.jpg" alt="logo"> AndyScans</a>
    <div class="account">
      <?php if ($user) { ?>
        <a class="hello" href="index.php?page=profile"><?php show_avatar($user["name"], $user["avatar"], "avatar-small"); ?> <span class="hello-name"><?php show_name($user["name"], $user["name_style"]); ?></span></a>
        <form class="inline-form" method="post" action="index.php">
          <input type="hidden" name="action" value="logout">
          <button class="btn btn-outline small" type="submit">Log out</button>
        </form>
      <?php } else { ?>
        <a class="btn btn-outline small" href="index.php?page=login">Log in</a>
        <a class="btn btn-red small" href="index.php?page=register">Register</a>
      <?php } ?>
    </div>
  </div>
  <div class="container menu">
    <a href="index.php?page=library" class="<?php if ($page == 'library') { echo 'active'; } ?>">Library</a>
    <a href="index.php?page=library#trending">Trending</a>
    <a href="index.php?page=me" class="<?php if ($page == 'me') { echo 'active'; } ?>">My Library</a>
    <a href="index.php?page=write" class="<?php if ($page == 'write' || $page == 'write_chapter') { echo 'active'; } ?>">Write</a>
    <?php if ($user) { ?>
      <a href="index.php?page=profile" class="<?php if ($page == 'profile') { echo 'active'; } ?>">Profile</a>
    <?php } ?>
    <?php if ($user && $user["role"] == "admin") { ?>
      <a href="index.php?page=admin" class="<?php if ($page == 'admin') { echo 'active'; } ?>">Admin</a>
    <?php } ?>
    <a href="index.php" class="<?php if ($page == 'about') { echo 'active'; } ?>">About</a>
  </div>
</div>

<div class="container">

<?php if ($page == "library") { ?>

  <div class="hero">
    <h1>Read novels, comics and manga for free</h1>
    <form class="search-form" method="get" action="index.php">
      <input type="hidden" name="page" value="library">
      <?php if ($type != "") { ?>
        <input type="hidden" name="type" value="<?php echo clean($type); ?>">
      <?php } ?>
      <input type="text" name="q" placeholder="Search titles" value="<?php echo clean($q); ?>">
      <button class="btn btn-red small" type="submit">Search</button>
    </form>
  </div>

  <?php if (!$user) { ?>
    <p class="notice">You are reading as a guest. You can read everything and your history is saved on this device. <a href="index.php?page=register">Register</a> to comment, favourite, rate and write your own stories.</p>
  <?php } ?>

  <div class="menu type-menu">
    <a href="index.php?page=library" class="<?php if ($q == '' && $type == '') { echo 'active'; } ?>">All</a>
    <?php foreach ($types as $t) { ?>
      <a href="index.php?page=library&type=<?php echo urlencode($t); ?>" class="<?php if ($type == $t) { echo 'active'; } ?>"><?php echo clean($t); ?></a>
    <?php } ?>
  </div>

  <?php if ($q != "" || $type != "") { ?>

    <h2 class="section-title">Results (<?php echo count($results); ?>)</h2>
    <?php if (count($results) == 0) { ?>
      <p class="muted">No titles found.</p>
    <?php } ?>
    <div class="book-grid">
      <?php foreach ($results as $s) { book_card($s, $s["chapters"] . " chapters, " . $s["status"]); } ?>
    </div>

  <?php } else { ?>

    <?php if (count($latest) == 0) { ?>
      <p class="muted" id="trending">There are no stories yet. Members can write the first one on the <a href="index.php?page=write">Write</a> page.</p>
    <?php } else { ?>

    <h2 class="section-title" id="trending">Trending this week</h2>
    <div class="book-grid">
      <?php foreach ($trending as $number => $s) { book_card($s, $s["chapters"] . " chapters, " . $s["status"], $number + 1); } ?>
    </div>

    <h2 class="section-title">Latest updates</h2>
    <div class="book-grid">
      <?php foreach ($latest as $s) { book_card($s, "Chapter " . $s["chapters"]); } ?>
    </div>

    <?php } ?>

  <?php } ?>

<?php } elseif ($page == "series") { ?>

  <div class="series-top">
    <?php if ($s["cover"] != "") { ?>
      <div class="series-cover" style="background-image: url(uploads/<?php echo clean($s["cover"]); ?>);"></div>
    <?php } else { ?>
      <div class="series-cover" style="background: hsl(<?php echo $s["hue"]; ?>, 70%, 60%);">
        <span class="book-type"><?php echo clean($s["type"]); ?></span>
        <span class="book-title"><?php echo clean($s["title"]); ?></span>
      </div>
    <?php } ?>
    <div class="series-info">
      <h1><?php echo clean($s["title"]); ?></h1>
      <p class="muted"><?php echo clean($s["type"]); ?> | <?php echo clean($s["status"]); ?> | <?php echo $total; ?> chapters</p>
      <?php if ($s["genre"] != "") { ?>
        <div class="genre-tags"><?php genre_tags($s["genre"]); ?></div>
      <?php } ?>
      <?php if ($s["author_name"] != "") { ?>
        <p class="muted">Author: <b><?php echo clean($s["author_name"]); ?></b></p>
        <?php if ($s["author"]) { ?>
          <p class="muted">Uploaded by <a href="index.php?page=profile&id=<?php echo $s["user_id"]; ?>"><?php show_name($s["author"], $s["author_style"]); ?></a></p>
        <?php } ?>
      <?php } elseif ($s["author"]) { ?>
        <p class="muted">Written by <a href="index.php?page=profile&id=<?php echo $s["user_id"]; ?>"><?php show_name($s["author"], $s["author_style"]); ?></a></p>
      <?php } ?>
      <p><?php echo clean($s["summary"]); ?></p>

      <div class="buttons">
        <?php if ($total == 0) { ?>
          <span class="muted">No chapters yet.</span>
        <?php } elseif ($last_read > 0) { ?>
          <a class="btn btn-red" id="read-button" href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $last_read; ?>">Continue chapter <?php echo $last_read; ?></a>
        <?php } else { ?>
          <a class="btn btn-red" id="read-button" href="index.php?page=read&id=<?php echo $id; ?>&c=1">Start reading</a>
        <?php } ?>

        <?php if ($user) { ?>
          <form method="post" action="index.php">
            <input type="hidden" name="action" value="favourite">
            <input type="hidden" name="series_id" value="<?php echo $id; ?>">
            <button class="btn btn-outline" type="submit">
              <?php if ($is_fav) { echo "Remove from favourites"; } else { echo "Add to favourites"; } ?>
            </button>
          </form>
        <?php } else { ?>
          <a class="btn btn-outline" href="index.php?page=login">Log in to favourite</a>
        <?php } ?>
        <?php if (can_edit($user, $s)) { ?>
          <a class="btn btn-outline" href="index.php?page=write_chapter&id=<?php echo $id; ?>">Add a chapter</a>
        <?php } ?>
        <?php if (can_edit($user, $s)) { ?>
          <a class="btn btn-outline" href="index.php?page=edit_story&id=<?php echo $id; ?>">Edit story</a>
        <?php } ?>
      </div>

      <div class="rating" id="rating">
        <?php if ($rating["total"] > 0) { ?>
          <b><?php echo number_format($rating["average"], 1); ?> / 5</b> <span class="muted">(<?php echo $rating["total"]; ?> ratings)</span>
        <?php } else { ?>
          <span class="muted">No ratings yet</span>
        <?php } ?>

        <?php if ($user) { ?>
          <form class="rate-form" method="post" action="index.php">
            <input type="hidden" name="action" value="rate">
            <input type="hidden" name="series_id" value="<?php echo $id; ?>">
            <span>Your rating:</span>
            <?php for ($n = 1; $n <= 5; $n++) { ?>
              <button type="submit" name="stars" value="<?php echo $n; ?>" class="rate-button <?php if ($n == $my_rating) { echo 'chosen'; } ?>"><?php echo $n; ?></button>
            <?php } ?>
            <span class="muted">out of 5</span>
          </form>
        <?php } else { ?>
          <p class="muted"><a href="index.php?page=login">Log in</a> to rate it out of 5.</p>
        <?php } ?>
      </div>
    </div>
  </div>

  <h2 class="section-title">Chapters</h2>
  <ul class="chapter-list">
    <?php for ($i = $total; $i >= 1; $i--) { ?>
      <li>
        <a href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $i; ?>" data-chapter="<?php echo $i; ?>">
          <span>Chapter <?php echo $i; ?><?php if (isset($chapter_titles[$i]) && $chapter_titles[$i] != "") { echo ": " . clean($chapter_titles[$i]); } ?></span>
          <?php if ($i == $last_read) { ?><span class="last-read">Last read</span><?php } ?>
        </a>
        <?php if (isset($chapter_titles[$i]) && can_edit($user, $s)) { ?>
          <a class="chapter-edit" href="index.php?page=edit_chapter&id=<?php echo $id; ?>&c=<?php echo $i; ?>">Edit</a>
        <?php } ?>
      </li>
    <?php } ?>
  </ul>

  <?php show_discussion($id, 0, $user); ?>

<?php } elseif ($page == "read") { ?>

  <div class="reader">
    <h1 class="reader-title"><?php echo clean($s["title"]); ?> <span>Chapter <?php echo $c; ?> of <?php echo $total; ?></span></h1>
    <?php if ($chapter && can_edit($user, $s)) { ?>
      <p><a class="btn btn-outline small" href="index.php?page=edit_chapter&id=<?php echo $id; ?>&c=<?php echo $c; ?>">Edit this chapter</a></p>
    <?php } ?>

    <div class="reader-buttons">
      <?php if ($c > 1) { ?>
        <a class="btn btn-outline small" href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $c - 1; ?>">Previous</a>
      <?php } else { ?>
        <span class="btn btn-outline small btn-off">Previous</span>
      <?php } ?>
      <a class="btn btn-outline small" href="index.php?page=series&id=<?php echo $id; ?>">All chapters</a>
      <?php if ($c < $total) { ?>
        <a class="btn btn-red small" href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $c + 1; ?>">Next</a>
      <?php } else { ?>
        <span class="btn btn-red small btn-off">Next</span>
      <?php } ?>
    </div>

    <?php if ($chapter) { ?>
      <?php if ($chapter["title"] != "") { ?>
        <h2 class="chapter-heading"><?php echo clean($chapter["title"]); ?></h2>
      <?php } ?>
      <?php foreach ($chapter_pictures as $picture) { ?>
        <img class="page-picture" src="uploads/<?php echo clean($picture["file"]); ?>" alt="Page">
      <?php } ?>
      <?php if ($chapter["body"] != "") { ?>
        <div class="story-text">
          <p><?php echo nl2br(clean($chapter["body"])); ?></p>
        </div>
      <?php } ?>
    <?php } else { for ($p = 1; $p <= 6; $p++) { ?>
      <div class="page-image" style="background: hsl(<?php echo ($s["hue"] + $p * 14) % 360; ?>, 65%, 62%);">
        Chapter <?php echo $c; ?> - Page <?php echo $p; ?>
      </div>
    <?php } } ?>

    <div class="reader-buttons">
      <?php if ($c > 1) { ?>
        <a class="btn btn-outline small" href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $c - 1; ?>">Previous</a>
      <?php } else { ?>
        <span class="btn btn-outline small btn-off">Previous</span>
      <?php } ?>
      <a class="btn btn-outline small" href="index.php?page=series&id=<?php echo $id; ?>">All chapters</a>
      <?php if ($c < $total) { ?>
        <a class="btn btn-red small" href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $c + 1; ?>">Next</a>
      <?php } else { ?>
        <span class="btn btn-red small btn-off">Next</span>
      <?php } ?>
    </div>

    <?php show_discussion($id, $c, $user); ?>
  </div>

<?php } elseif ($page == "me") { ?>

  <h1 class="page-title">My Library</h1>

  <div class="menu type-menu">
    <a href="index.php?page=me&tab=favourites" class="<?php if ($tab == 'favourites') { echo 'active'; } ?>">Favourites</a>
    <a href="index.php?page=me&tab=history" class="<?php if ($tab == 'history') { echo 'active'; } ?>">History</a>
    <a href="index.php?page=me&tab=comments" class="<?php if ($tab == 'comments') { echo 'active'; } ?>">Comments</a>
  </div>

  <?php if (!$user && $tab != "history") { ?>

    <div class="form-box">
      <h3>This is for members only</h3>
      <p class="muted">Log in or register to use favourites and comments. Guests can still read everything and keep a history.</p>
      <a class="btn btn-red" href="index.php?page=register">Register</a>
      <a class="btn btn-outline" href="index.php?page=login">Log in</a>
    </div>

  <?php } elseif (!$user) { ?>

    <p class="notice">Your history is saved on this device only. <a href="index.php?page=register">Register</a> to keep it on every device.</p>
    <p class="muted" id="guest-empty" hidden>You have not read anything yet.</p>
    <div class="book-grid" id="guest-history"></div>
    <p><button class="btn btn-outline small" type="button" id="guest-clear" hidden>Clear history</button></p>

  <?php } elseif ($tab == "favourites") { ?>

    <?php if (count($rows) == 0) { ?>
      <p class="muted">No favourites yet. Open a series and press "Add to favourites".</p>
    <?php } ?>
    <div class="book-grid">
      <?php foreach ($rows as $s) { book_card($s, $s["chapters"] . " chapters, " . $s["status"]); } ?>
    </div>

  <?php } elseif ($tab == "history") { ?>

    <?php if (count($rows) == 0) { ?>
      <p class="muted">You have not read anything yet.</p>
    <?php } else { ?>
      <div class="book-grid">
        <?php foreach ($rows as $s) { book_card($s, "Chapter " . $s["last_chapter"]); } ?>
      </div>
      <form class="clear-form" method="post" action="index.php">
        <input type="hidden" name="action" value="clear_history">
        <button class="btn btn-outline small" type="submit">Clear history</button>
      </form>
    <?php } ?>

  <?php } else { ?>

    <?php if (count($rows) == 0) { ?>
      <p class="muted">You have not commented yet.</p>
    <?php } ?>
    <?php foreach ($rows as $r) { ?>
      <div class="comment">
        <p class="comment-name"><b><a href="index.php?page=series&id=<?php echo $r["series_id"]; ?>#comments"><?php echo clean($r["title"]); ?></a></b> <span><?php echo substr($r["created_at"], 0, 10); ?></span></p>
        <p><?php echo nl2br(clean($r["body"])); ?></p>
      </div>
    <?php } ?>

  <?php } ?>

<?php } elseif ($page == "profile") { ?>

  <div class="profile-top">
    <?php show_avatar($owner["name"], $owner["avatar"], "avatar-big"); ?>
    <div class="profile-info">
      <h1><?php show_name($owner["name"], $owner["name_style"]); ?> <?php show_badge(member_title($owner["title_id"], $owner_points, $owner["role"])); ?></h1>
      <?php if ($is_me) { ?>
        <p class="muted">Email: <?php echo clean($my_email); ?> (only you can see this)</p>
      <?php } ?>
      <?php if ($owner["bio"] != "") { ?>
        <p><?php echo nl2br(clean($owner["bio"])); ?></p>
      <?php } else { ?>
        <p class="muted">No bio yet.</p>
      <?php } ?>
    </div>
  </div>

  <?php if (isset($_GET["saved"])) { ?>
    <p class="notice">Your profile was saved.</p>
  <?php } ?>

  <div class="tabs">
    <a href="index.php?page=profile&id=<?php echo $owner["id"]; ?>&tab=favourites" class="<?php if ($tab == 'favourites') { echo 'active'; } ?>">Favourites (<?php echo count($their_favourites); ?>)</a>
    <a href="index.php?page=profile&id=<?php echo $owner["id"]; ?>&tab=stories" class="<?php if ($tab == 'stories') { echo 'active'; } ?>">Stories (<?php echo count($their_stories); ?>)</a>
    <?php if ($can_edit_profile) { ?>
      <a href="index.php?page=profile&id=<?php echo $owner["id"]; ?>&tab=settings" class="<?php if ($tab == 'settings') { echo 'active'; } ?>">Edit profile</a>
    <?php } ?>
  </div>

  <?php if ($tab == "settings") { ?>

    <form class="form-box" method="post" action="index.php?page=profile&id=<?php echo $owner["id"]; ?>&tab=settings" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_profile">
      <input type="hidden" name="user_id" value="<?php echo $owner["id"]; ?>">
      <div class="form-row">
        <label for="photo">Profile photo</label>
        <input type="file" id="photo" name="photo" accept="image/*">
        <p class="muted hint">Any picture (JPG, PNG, GIF, WEBP...), up to 50 MB.</p>
      </div>
      <div class="form-row">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" maxlength="60" value="<?php echo clean($form_name); ?>" required>
      </div>
      <div class="form-row">
        <label for="bio">Bio</label>
        <textarea id="bio" name="bio" rows="4" maxlength="300"><?php echo clean($form_bio); ?></textarea>
      </div>
      <p class="error"><?php echo clean($error); ?></p>
      <button class="btn btn-red" type="submit">Save</button>
    </form>

  <?php } elseif ($tab == "stories") { ?>

    <?php if ($is_me) { ?>
      <p><a class="btn btn-red small" href="index.php?page=write">Write a new story</a></p>
    <?php } ?>
    <?php if (count($their_stories) == 0) { ?>
      <p class="muted">No stories yet.</p>
    <?php } ?>
    <div class="book-grid">
      <?php foreach ($their_stories as $s) { book_card($s, $s["chapters"] . " chapters, " . $s["status"]); } ?>
    </div>

  <?php } else { ?>

    <?php if (count($their_favourites) == 0) { ?>
      <p class="muted">No favourites yet.</p>
    <?php } ?>
    <div class="book-grid">
      <?php foreach ($their_favourites as $s) { book_card($s, $s["chapters"] . " chapters, " . $s["status"]); } ?>
    </div>

  <?php } ?>

<?php } elseif ($page == "write") { ?>

  <h1 class="page-title">Create a story</h1>
  <?php if ($user && $user["role"] != "admin") { ?>
    <p class="muted">Members can write novels, books and kids stories. Manhwa, manga, manhua and comics are posted by the admin.</p>
  <?php } ?>

  <form class="write-form" method="post" action="index.php?page=write" enctype="multipart/form-data">
    <input type="hidden" name="action" value="publish_story">

    <div class="write-layout">
      <div class="write-cover">
        <label class="cover-picker" id="cover-preview" for="cover">Add a cover</label>
        <input class="hidden-file" type="file" id="cover" name="cover" accept="image/*">
        <p class="muted hint">Tall pictures look best. A cover is optional. Any picture up to 50 MB.</p>
      </div>

      <div class="write-fields">
        <label for="title">Story title</label>
        <input class="big-input" type="text" id="title" name="title" maxlength="120" placeholder="Untitled story" value="<?php if (isset($_POST['title'])) { echo clean($_POST['title']); } ?>" required>

        <?php if ($user && $user["role"] == "admin") { ?>
          <label for="author_name">Original author</label>
          <input type="text" id="author_name" name="author_name" maxlength="100" placeholder="The name of the real author" value="<?php if (isset($_POST['author_name'])) { echo clean($_POST['author_name']); } ?>">
          <p class="muted hint">Type the name of the author of this work. You are the uploader, so your name is shown as "Uploaded by".</p>
        <?php } ?>

        <label for="summary">Description</label>
        <textarea id="summary" name="summary" rows="6" maxlength="300" placeholder="What is your story about?" required><?php if (isset($_POST['summary'])) { echo clean($_POST['summary']); } ?></textarea>

        <label for="type">Type</label>
        <select id="type" name="type">
          <?php foreach (types_for($user) as $t) { ?>
            <option value="<?php echo clean($t); ?>" <?php if (isset($_POST['type']) && $_POST['type'] == $t) { echo 'selected'; } ?>><?php echo clean($t); ?></option>
          <?php } ?>
        </select>

        <label>Genres (pick up to 5)</label>
        <?php
        $selected = [];
        if (isset($_POST["genres"])) {
            $selected = pick_genres($genres);
        }
        genre_boxes($genres, $selected);
        ?>

        <div class="pages-upload">
          <label for="pages">Pictures of chapter 1 (optional, up to 100)</label>
          <input type="file" id="pages" name="pages[]" accept="image/*" multiple>
          <p class="muted hint" id="pages-info">Pick all the pictures at once. They are shown in the order of their file names (page01.jpg, page02.jpg...). Up to 100 pictures, 50 MB each. You can add more chapters later.</p>
        </div>

        <p class="error"><?php echo clean($error); ?></p>
        <button class="btn btn-red" type="submit">Publish story</button>
      </div>
    </div>
  </form>

<?php } elseif ($page == "write_chapter") { ?>

  <form class="editor" method="post" action="index.php?page=write_chapter&id=<?php echo $id; ?>" enctype="multipart/form-data">
    <input type="hidden" name="action" value="add_chapter">
    <input type="hidden" name="series_id" value="<?php echo $id; ?>">

    <div class="editor-top">
      <span class="muted"><?php echo clean($story["title"]); ?> - part <?php echo $story["chapters"] + 1; ?></span>
      <button class="btn btn-red small" type="submit">Publish</button>
    </div>

    <input class="editor-title" type="text" name="chapter_title" maxlength="120" placeholder="Untitled part <?php echo $story["chapters"] + 1; ?>" value="<?php if (isset($_POST['chapter_title'])) { echo clean($_POST['chapter_title']); } ?>">
    <div class="pages-upload">
      <label for="pages">Upload the pages or pictures (up to 100)</label>
      <input type="file" id="pages" name="pages[]" accept="image/*" multiple>
      <p class="muted hint" id="pages-info">Pick all the pictures of this chapter at once. They are shown in the order of their file names (page01.jpg, page02.jpg...). Up to 100 pages, 50 MB each.</p>
    </div>

    <textarea class="editor-text" name="chapter_text" placeholder="Or write the text of the chapter here (novels and stories)..."><?php if (isset($_POST['chapter_text'])) { echo clean($_POST['chapter_text']); } ?></textarea>
    <p class="error"><?php echo clean($error); ?></p>
  </form>

<?php } elseif ($page == "edit_story") { ?>

  <h1 class="page-title">Edit story</h1>

  <form class="write-form" method="post" action="index.php?page=edit_story&id=<?php echo $id; ?>" enctype="multipart/form-data">
    <input type="hidden" name="action" value="edit_story">
    <input type="hidden" name="series_id" value="<?php echo $id; ?>">

    <div class="write-layout">
      <div class="write-cover">
        <?php if ($story["cover"] != "") { ?>
          <label class="cover-picker" id="cover-preview" for="cover" style="background-image: url(uploads/<?php echo clean($story["cover"]); ?>);"></label>
        <?php } else { ?>
          <label class="cover-picker" id="cover-preview" for="cover">Add a cover</label>
        <?php } ?>
        <input class="hidden-file" type="file" id="cover" name="cover" accept="image/*">
        <p class="muted hint">Click the cover to choose a new picture. Any picture up to 50 MB.</p>
        <?php if ($story["cover"] != "") { ?>
          <label class="check-line"><input type="checkbox" name="remove_cover"> Remove the cover</label>
        <?php } ?>
      </div>

      <div class="write-fields">
        <label for="title">Story title</label>
        <input class="big-input" type="text" id="title" name="title" maxlength="120" placeholder="Untitled story" value="<?php echo clean($f_title); ?>" required>

        <?php if ($user && $user["role"] == "admin") { ?>
          <label for="author_name">Original author</label>
          <input type="text" id="author_name" name="author_name" maxlength="100" placeholder="The name of the real author" value="<?php echo clean($f_author_name); ?>">
        <?php } ?>

        <label for="summary">Description</label>
        <textarea id="summary" name="summary" rows="6" maxlength="300" required><?php echo clean($f_summary); ?></textarea>

        <label for="type">Type</label>
        <select id="type" name="type">
          <?php foreach (types_for($user, $story["type"]) as $t) { ?>
            <option value="<?php echo clean($t); ?>" <?php if ($f_type == $t) { echo 'selected'; } ?>><?php echo clean($t); ?></option>
          <?php } ?>
        </select>

        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach ($statuses as $st) { ?>
            <option value="<?php echo clean($st); ?>" <?php if ($f_status == $st) { echo 'selected'; } ?>><?php echo clean($st); ?></option>
          <?php } ?>
        </select>

        <label>Genres (pick up to 5)</label>
        <?php genre_boxes($genres, $f_genres); ?>

        <?php if ($user && $user["role"] == "admin") { ?>
          <label for="author_id">Uploaded by (the member this story belongs to)</label>
          <select id="author_id" name="author_id">
            <option value="0">Nobody (a story of the site)</option>
            <?php foreach ($all_members as $member) { ?>
              <option value="<?php echo $member["id"]; ?>" <?php if ($f_author == $member["id"]) { echo 'selected'; } ?>><?php echo clean($member["name"]); ?></option>
            <?php } ?>
          </select>
        <?php } ?>

        <p class="error"><?php echo clean($error); ?></p>
        <button class="btn btn-red" type="submit">Save changes</button>
        <a class="btn btn-outline" href="index.php?page=series&id=<?php echo $id; ?>">Cancel</a>
      </div>
    </div>
  </form>

  <form class="delete-form" method="post" action="index.php" data-confirm="Delete this story with all its chapters, comments and pictures? This cannot be undone.">
    <input type="hidden" name="action" value="delete_story">
    <input type="hidden" name="series_id" value="<?php echo $id; ?>">
    <button class="btn btn-outline small" type="submit">Delete this story</button>
  </form>

<?php } elseif ($page == "edit_chapter") { ?>

  <form class="editor" method="post" action="index.php?page=edit_chapter&id=<?php echo $id; ?>&c=<?php echo $c; ?>" enctype="multipart/form-data">
    <input type="hidden" name="action" value="edit_chapter">
    <input type="hidden" name="series_id" value="<?php echo $id; ?>">
    <input type="hidden" name="chapter_number" value="<?php echo $c; ?>">

    <div class="editor-top">
      <span class="muted"><?php echo clean($story["title"]); ?> - chapter <?php echo $c; ?></span>
      <button class="btn btn-red small" type="submit">Save changes</button>
    </div>

    <input class="editor-title" type="text" name="chapter_title" maxlength="120" placeholder="Untitled part <?php echo $c; ?>" value="<?php echo clean($f_title); ?>">

    <?php if (count($edit_pages) > 0) { ?>
      <p class="muted">This chapter has <?php echo count($edit_pages); ?> pages. Tick the pages you want to remove.</p>
      <div class="thumb-list">
        <?php foreach ($edit_pages as $number => $picture) { ?>
          <label class="thumb">
            <img src="uploads/<?php echo clean($picture["file"]); ?>" alt="Page">
            <span><input type="checkbox" name="remove_pages[]" value="<?php echo $picture["id"]; ?>"> Page <?php echo $number + 1; ?></span>
          </label>
        <?php } ?>
      </div>
    <?php } ?>

    <div class="pages-upload">
      <label for="pages">Add more pages</label>
      <input type="file" id="pages" name="pages[]" accept="image/*" multiple>
      <p class="muted hint" id="pages-info">New pages are added at the end. A chapter can have 100 pages at most, 50 MB each.</p>
    </div>

    <textarea class="editor-text" name="chapter_text" placeholder="The text of the chapter (novels and stories)..."><?php echo clean($f_text); ?></textarea>
    <p class="error"><?php echo clean($error); ?></p>
    <p><a href="index.php?page=read&id=<?php echo $id; ?>&c=<?php echo $c; ?>">Cancel</a></p>
  </form>

<?php } elseif ($page == "admin") { ?>

  <h1 class="page-title">Admin panel</h1>

  <div class="tabs">
    <a href="index.php?page=admin&tab=users" class="<?php if ($tab == 'users') { echo 'active'; } ?>">Users</a>
    <a href="index.php?page=admin&tab=stories" class="<?php if ($tab == 'stories') { echo 'active'; } ?>">Stories</a>
    <a href="index.php?page=admin&tab=comments" class="<?php if ($tab == 'comments') { echo 'active'; } ?>">Comments</a>
    <a href="index.php?page=admin&tab=titles" class="<?php if ($tab == 'titles') { echo 'active'; } ?>">Titles</a>
  </div>

  <?php if ($tab == "users") { ?>

    <p class="muted">Give a name effect (fire, ice...) or a title to a member. Only the admin can do this. Titles are made in the Titles tab.</p>
    <div class="effect-preview">
      <?php foreach ($name_styles as $key => $label) { ?>
        <span><?php show_name($label, $key); ?></span>
      <?php } ?>
    </div>
    <form class="search-form admin-search" method="get" action="index.php">
      <input type="hidden" name="page" value="admin">
      <input type="hidden" name="tab" value="users">
      <input type="text" name="q" placeholder="Search a name" value="<?php echo clean($q); ?>">
      <button class="btn btn-red small" type="submit">Search</button>
    </form>

    <?php foreach ($rows as $r) { ?>
      <div class="admin-row">
        <div class="admin-who">
          <?php show_avatar($r["name"], $r["avatar"], "avatar-small"); ?>
          <a href="index.php?page=profile&id=<?php echo $r["id"]; ?>"><?php show_name($r["name"], $r["name_style"]); ?></a>
          <span class="muted">#<?php echo $r["id"]; ?></span>
          <?php if ($r["role"] == "admin") { ?><span class="admin-tag">Admin</span><?php } ?>
        </div>

        <form class="admin-form" method="post" action="index.php">
          <input type="hidden" name="action" value="admin_style">
          <input type="hidden" name="user_id" value="<?php echo $r["id"]; ?>">
          <select name="name_style">
            <option value="">No effect</option>
            <?php foreach ($name_styles as $key => $label) { ?>
              <option value="<?php echo $key; ?>" <?php if ($r["name_style"] == $key) { echo 'selected'; } ?>><?php echo $label; ?></option>
            <?php } ?>
          </select>
          <button class="btn btn-outline small" type="submit">Give effect</button>
        </form>

        <form class="admin-form" method="post" action="index.php">
          <input type="hidden" name="action" value="admin_give_title">
          <input type="hidden" name="user_id" value="<?php echo $r["id"]; ?>">
          <select name="title_id">
            <option value="0">No given title</option>
            <?php foreach ($all_titles as $t) { ?>
              <option value="<?php echo $t["id"]; ?>" <?php if ($r["title_id"] == $t["id"]) { echo 'selected'; } ?>><?php echo clean($t["name"]); ?></option>
            <?php } ?>
          </select>
          <button class="btn btn-outline small" type="submit">Give title</button>
        </form>

        <?php if ($user && $r["id"] != $user["id"]) { ?>
          <form class="admin-form" method="post" action="index.php">
            <input type="hidden" name="action" value="admin_role">
            <input type="hidden" name="user_id" value="<?php echo $r["id"]; ?>">
            <?php if ($r["role"] == "admin") { ?>
              <input type="hidden" name="role" value="user">
              <button class="btn btn-outline small" type="submit">Remove admin</button>
            <?php } else { ?>
              <input type="hidden" name="role" value="admin">
              <button class="btn btn-outline small" type="submit">Make admin</button>
            <?php } ?>
          </form>
        <?php } ?>
      </div>
    <?php } ?>

  <?php } elseif ($tab == "stories") { ?>

    <?php foreach ($rows as $r) { ?>
      <div class="admin-row">
        <div class="admin-who">
          <a href="index.php?page=series&id=<?php echo $r["id"]; ?>"><?php echo clean($r["title"]); ?></a>
          <span class="muted"><?php echo clean($r["type"]); ?><?php if ($r["author"]) { echo " | by " . clean($r["author"]); } ?></span>
        </div>
        <form class="admin-form" method="post" action="index.php" data-confirm="Delete this story with everything in it?">
          <input type="hidden" name="action" value="admin_delete_story">
          <input type="hidden" name="series_id" value="<?php echo $r["id"]; ?>">
          <button class="btn btn-outline small" type="submit">Delete</button>
        </form>
      </div>
    <?php } ?>

  <?php } elseif ($tab == "titles") { ?>

    <p class="muted">Titles are the animated badges next to a name in the comments. A title with points is earned by itself when a member reaches that many points (the comments they wrote plus the stories they read). A title that is "only given" can only be given away by you, from the Users tab.</p>

    <h3>Make a new title</h3>
    <form class="title-form" method="post" action="index.php">
      <input type="hidden" name="action" value="admin_title_create">
      <input type="text" name="title_name" maxlength="30" placeholder="Name, for example Demon King" required>
      <label>Points <input type="number" name="min_points" min="0" value="0"></label>
      <select name="style">
        <?php foreach ($badge_styles as $key => $label) { ?>
          <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
        <?php } ?>
      </select>
      <label><input type="checkbox" name="given_only"> Only given by the admin</label>
      <button class="btn btn-red small" type="submit">Add title</button>
    </form>

    <h3 class="titles-heading">All titles</h3>
    <?php foreach ($all_titles as $t) { ?>
      <div class="title-row">
        <div class="title-preview"><?php show_badge($t); ?></div>
        <form class="title-form" method="post" action="index.php">
          <input type="hidden" name="action" value="admin_title_save">
          <input type="hidden" name="title_id" value="<?php echo $t["id"]; ?>">
          <input type="text" name="title_name" maxlength="30" value="<?php echo clean($t["name"]); ?>" required>
          <label>Points <input type="number" name="min_points" min="0" value="<?php echo $t["min_points"]; ?>"></label>
          <select name="style">
            <?php foreach ($badge_styles as $key => $label) { ?>
              <option value="<?php echo $key; ?>" <?php if ($t["style"] == $key) { echo 'selected'; } ?>><?php echo $label; ?></option>
            <?php } ?>
          </select>
          <label><input type="checkbox" name="given_only" <?php if ($t["given_only"] == 1) { echo 'checked'; } ?>> Only given</label>
          <button class="btn btn-outline small" type="submit">Save</button>
        </form>
        <form class="admin-form" method="post" action="index.php" data-confirm="Delete this title? Members who have it will lose it.">
          <input type="hidden" name="action" value="admin_title_delete">
          <input type="hidden" name="title_id" value="<?php echo $t["id"]; ?>">
          <button class="btn btn-outline small" type="submit">Delete</button>
        </form>
      </div>
    <?php } ?>

  <?php } else { ?>

    <?php if (count($rows) == 0) { ?>
      <p class="muted">No comments yet.</p>
    <?php } ?>
    <?php foreach ($rows as $r) { ?>
      <div class="admin-comment">
        <p class="muted"><b><?php echo clean($r["name"]); ?></b> on <?php echo clean($r["title"]); ?></p>
        <form method="post" action="index.php">
          <input type="hidden" name="action" value="admin_edit_comment">
          <input type="hidden" name="comment_id" value="<?php echo $r["id"]; ?>">
          <textarea name="comment" rows="2" maxlength="1000" required><?php echo clean($r["body"]); ?></textarea>
          <button class="btn btn-outline small" type="submit">Save</button>
        </form>
        <form class="admin-form" method="post" action="index.php" data-confirm="Delete this comment?">
          <input type="hidden" name="action" value="admin_delete_comment">
          <input type="hidden" name="comment_id" value="<?php echo $r["id"]; ?>">
          <button class="btn btn-outline small" type="submit">Delete</button>
        </form>
      </div>
    <?php } ?>

  <?php } ?>

<?php } elseif ($page == "register") { ?>

  <div class="form-box">
    <h1>Create your account</h1>
    <p class="muted">Members can comment, favourite, rate, write stories and have a profile.</p>

    <form method="post" action="index.php?page=register">
      <input type="hidden" name="action" value="register">

      <div class="form-row">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" maxlength="60" value="<?php if (isset($_POST['name'])) { echo clean($_POST['name']); } ?>" required>
      </div>
      <div class="form-row">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php if (isset($_POST['email'])) { echo clean($_POST['email']); } ?>" required>
      </div>
      <div class="form-row">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" required>
        <label class="show-pass"><input type="checkbox" id="show-password"> Show password</label>
      </div>
      <div class="form-row">
        <label for="birthday">Birthday</label>
        <input type="date" id="birthday" name="birthday" max="<?php echo date('Y-m-d'); ?>" value="<?php if (isset($_POST['birthday'])) { echo clean($_POST['birthday']); } ?>" required>
      </div>

      <p class="error"><?php echo clean($error); ?></p>
      <button class="btn btn-red full" type="submit">Create account</button>
    </form>

    <p class="center muted">Already have an account? <a href="index.php?page=login">Log in</a></p>
  </div>

<?php } elseif ($page == "login") { ?>

  <div class="form-box">
    <h1>Log in</h1>
    <p class="muted">Welcome back to AndyScans.</p>

    <form method="post" action="index.php?page=login">
      <input type="hidden" name="action" value="login">

      <div class="form-row">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php if (isset($_POST['email'])) { echo clean($_POST['email']); } ?>" required>
      </div>
      <div class="form-row">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        <label class="show-pass"><input type="checkbox" id="show-password"> Show password</label>
      </div>

      <p class="error"><?php echo clean($error); ?></p>
      <button class="btn btn-red full" type="submit">Log in</button>
    </form>

    <p class="center muted">New here? <a href="index.php?page=register">Create an account</a></p>
  </div>

<?php } else { ?>

  <div class="about-hero">
    <img class="big-logo" src="image/logo.jpg" alt="AndyScans logo">
    <h1>AndyScans</h1>
    <p class="about-text">Read novels, books, kids stories, manhwa, manhua, comics and manga online for free. You do not need an account to start reading.</p>
    <a class="btn btn-red" href="index.php?page=library">Go to the library</a>
    <?php if (!$user) { ?>
      <a class="btn btn-outline" href="index.php?page=register">Register</a>
    <?php } ?>
  </div>

  <h2 class="section-title">What is inside</h2>
  <div class="category-grid">
    <div class="category" style="background: #f4c542;"><h3>Novels</h3><p>Long stories you read chapter by chapter.</p></div>
    <div class="category" style="background: #b9a5f5;"><h3>Books</h3><p>Books to read from the first page to the last.</p></div>
    <div class="category" style="background: #6fd9b5;"><h3>Kids stories</h3><p>Short, friendly stories for young readers.</p></div>
    <div class="category" style="background: #f58ca9;"><h3>Manga</h3><p>Japanese comics.</p></div>
    <div class="category" style="background: #7fa9f5;"><h3>Manhwa</h3><p>Korean comics.</p></div>
    <div class="category" style="background: #f5a77f;"><h3>Manhua</h3><p>Chinese comics.</p></div>
    <div class="category" style="background: #bde36f;"><h3>Comics</h3><p>Comics from all over the world.</p></div>
  </div>

  <h2 class="section-title">Guest or member</h2>
  <p class="muted">Anyone can read for free, but guests do not get the member features.</p>
  <div class="compare">
    <div class="compare-box">
      <h3>Guest</h3>
      <ul>
        <li>Can read for free</li>
        <li>History is saved on this device</li>
        <li class="no">Cannot comment</li>
        <li class="no">Cannot favourite or rate</li>
        <li class="no">Cannot write stories</li>
      </ul>
    </div>
    <div class="compare-box member-box">
      <h3>Member</h3>
      <ul>
        <li>Can read for free</li>
        <li>History is saved on your account</li>
        <li>Can comment</li>
        <li>Can favourite and rate (out of 5)</li>
        <li>Can write and publish their own novels, books and kids stories</li>
        <li>Has a profile with a photo and a bio</li>
      </ul>
    </div>
  </div>

  <?php if (!$user) { ?>
    <h2 class="section-title">How to register</h2>
    <ol class="steps">
      <li>Click Register at the top of the page.</li>
      <li>Fill in your name, email, password and birthday.</li>
      <li>Now you can comment, favourite and keep your history.</li>
    </ol>
  <?php } ?>

<?php } ?>

</div>

<div class="footer">
  <div class="container">
    AndyScans - novels, books, kids stories, manhwa, manhua, comics and manga.
    <a href="index.php">About</a>
  </div>
</div>

<script src="script.js?v=<?php echo filemtime(__DIR__ . "/script.js"); ?>"></script>
</body>
</html>
