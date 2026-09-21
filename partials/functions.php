<?php
function handle_post(&$posts, $user) {
    $msg = $_POST["message"] ?? "";
    $img = $_POST["image"] ?? "";
    if (trim($msg) !== "") {
        $posts[] = [
            "user" => $user,
            "message" => $msg,
            "image" => $img,
            "likes" => 0,
            "comments" => []
        ];
    }
}

function handle_like(&$posts) {
    $i = intval($_POST["index"]);
    if (isset($posts[$i])) {
        $posts[$i]["likes"]++;
    }
}

function handle_comment(&$posts, $user) {
    $i = intval($_POST["index"]);
    $comment = trim($_POST["comment"]);
    if ($comment !== "" && isset($posts[$i])) {
        $posts[$i]["comments"][] = "@$user: " . $comment;
    }
}
