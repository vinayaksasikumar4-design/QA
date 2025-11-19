<?php
session_start();
include '../includes/config.php';

$search = isset($_POST['search']) ? trim($_POST['search']) : '';

if ($search !== '') {
    $stmt = $conn->prepare("SELECT q.id, q.title, q.created_at, u.username 
                            FROM questions q
                            JOIN users u ON q.user_id = u.id
                            WHERE q.title LIKE :search OR q.description LIKE :search
                            ORDER BY q.created_at DESC");
    $stmt->execute([':search' => "%$search%"]);
} else {
    $stmt = $conn->query("SELECT q.id, q.title, q.created_at, u.username 
                          FROM questions q
                          JOIN users u ON q.user_id = u.id
                          ORDER BY q.created_at DESC");
}

$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($questions) > 0) {
    echo '<ul>';
    foreach ($questions as $q) {
        echo '<li>
                <a href="/QA/question.php?id=' . $q['id'] . '">' . htmlspecialchars($q['title']) . '</a><br>
                <small>Posted by ' . htmlspecialchars($q['username']) . ' on ' . htmlspecialchars($q['created_at']) . '</small>
              </li>
              <hr>';
    }
    echo '</ul>';
} else {
    echo '<p>No questions found.</p>';
}
?>
