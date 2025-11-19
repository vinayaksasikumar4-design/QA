<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$target_type = $_POST['target_type'];
$target_id = (int)$_POST['target_id'];
$vote_value = (int)$_POST['vote_value'];  

// Check old vote
$stmt = $conn->prepare("
    SELECT vote_value FROM votes
    WHERE user_id = :uid AND target_type = :tt AND target_id = :tid
");
$stmt->execute([
    ':uid' => $user_id,
    ':tt'  => $target_type,
    ':tid' => $target_id
]);
$oldVote = $stmt->fetch(PDO::FETCH_ASSOC);

if ($oldVote) {

    if ($oldVote['vote_value'] == $vote_value) {
        // User clicked same button → remove vote (toggle)
        $del = $conn->prepare("DELETE FROM votes WHERE user_id = :uid AND target_type = :tt AND target_id = :tid");
        $del->execute([
            ':uid' => $user_id,
            ':tt'  => $target_type,
            ':tid' => $target_id
        ]);
    } else {
        // Switch vote (like → dislike or opposite)
        $upd = $conn->prepare("
            UPDATE votes SET vote_value = :vv
            WHERE user_id = :uid AND target_type = :tt AND target_id = :tid
        ");
        $upd->execute([
            ':vv' => $vote_value,
            ':uid' => $user_id,
            ':tt' => $target_type,
            ':tid' => $target_id
        ]);
    }

} else {
    // Insert new vote
    $ins = $conn->prepare("
        INSERT INTO votes (user_id, target_type, target_id, vote_value)
        VALUES (:uid, :tt, :tid, :vv)
    ");
    $ins->execute([
        ':uid' => $user_id,
        ':tt'  => $target_type,
        ':tid' => $target_id,
        ':vv'  => $vote_value
    ]);
}

// Return updated counts
$counts = $conn->prepare("
    SELECT 
        SUM(vote_value = 1) AS likes,
        SUM(vote_value = -1) AS dislikes
    FROM votes
    WHERE target_type = :tt AND target_id = :tid
");
$counts->execute([':tt' => $target_type, ':tid' => $target_id]);
$result = $counts->fetch(PDO::FETCH_ASSOC);

echo json_encode($result);
exit();
?>
