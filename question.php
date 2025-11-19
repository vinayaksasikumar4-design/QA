<?php
session_start();
include 'includes/config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// Get question ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid question ID.");
}
$question_id = (int)$_GET['id'];

// Handle reply submission (NORMAL POST)
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content']);
    $user_id = $_SESSION['user_id'];
    $parent_id = isset($_POST['parent_id']) && is_numeric($_POST['parent_id']) ? (int)$_POST['parent_id'] : NULL;

    if (!empty($content)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO replies (question_id, user_id, parent_id, content)
                VALUES (:qid, :uid, :pid, :content)
            ");
            $stmt->execute([
                ':qid' => $question_id,
                ':uid' => $user_id,
                ':pid' => $parent_id,
                ':content' => $content
            ]);
            $message = "Reply posted successfully!";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Please write something before submitting.";
    }
}

// Fetch main question
$stmt = $conn->prepare("
    SELECT q.title, q.description, q.created_at, u.username
    FROM questions q
    JOIN users u ON q.user_id = u.id
    WHERE q.id = :id
");
$stmt->execute([':id' => $question_id]);
$question = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$question) die("Question not found.");


// Fetch all replies
$stmt = $conn->prepare("
    SELECT r.*, u.username
    FROM replies r
    JOIN users u ON r.user_id = u.id
    WHERE r.question_id = :qid
    ORDER BY r.created_at ASC
");
$stmt->execute([':qid' => $question_id]);
$allReplies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group replies by parent ID
$repliesByParent = [];
foreach ($allReplies as $reply) {
    $pid = ($reply['parent_id'] === NULL) ? 0 : $reply['parent_id'];
    $repliesByParent[$pid][] = $reply;
}

// Recursive display function
function displayReplies($parent_id, $repliesByParent, $level = 0) {
    if (!isset($repliesByParent[$parent_id])) return;

    foreach ($repliesByParent[$parent_id] as $reply) {

        echo "<div style='margin-left:" . ($level * 25) . "px; border-left:1px solid #ccc; padding-left:10px;'>";

        echo "<p>" . nl2br(htmlspecialchars($reply['content'])) . "</p>";
        echo "<small>By " . htmlspecialchars($reply['username']) .
             " on " . htmlspecialchars($reply['created_at']) . "</small><br><br>";

        // Voting for replies
        echo "
            <button class='vote-btn' data-type='reply' data-id='{$reply['id']}' data-value='1'>👍</button>
            <span id='likes-reply-{$reply['id']}'></span>

            <button class='vote-btn' data-type='reply' data-id='{$reply['id']}' data-value='-1'>👎</button>
            <span id='dislikes-reply-{$reply['id']}'></span>
            <br><br>
        ";

        // Reply-to-reply form
        echo "<form method='POST'>
                <input type='hidden' name='parent_id' value='{$reply['id']}'>
                <textarea name='content' rows='2' cols='60' placeholder='Reply here...'></textarea><br>
                <button type='submit'>Reply</button>
              </form>";

        echo "</div>";

        displayReplies($reply['id'], $repliesByParent, $level + 1);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($question['title']); ?></title>
</head>
<body>

<h2><?php echo htmlspecialchars($question['title']); ?></h2>
<p><?php echo nl2br(htmlspecialchars($question['description'])); ?></p>
<small>Posted by <?php echo htmlspecialchars($question['username']); ?> 
on <?php echo htmlspecialchars($question['created_at']); ?></small>

<br><br>

<!-- Voting for main question -->
<button class="vote-btn" 
        data-type="question" 
        data-id="<?php echo $question_id; ?>" 
        data-value="1">👍</button>
<span id="likes-question-<?php echo $question_id; ?>"></span>

<button class="vote-btn" 
        data-type="question" 
        data-id="<?php echo $question_id; ?>" 
        data-value="-1">👎</button>
<span id="dislikes-question-<?php echo $question_id; ?>"></span>

<hr>

<h3>Replies</h3>
<?php if (!empty($message)) echo "<p>$message</p>"; ?>

<?php displayReplies(0, $repliesByParent); ?>

<hr>

<h3>Post a Reply to the Question</h3>
<form method="POST">
    <input type="hidden" name="parent_id" value="">
    <textarea name="content" rows="5" cols="60" placeholder="Write your reply..." required></textarea><br><br>
    <button type="submit">Submit Reply</button>
</form>

<p><a href="index.php">← Back to Home</a></p>

<!-- jQuery for voting -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).on('click', '.vote-btn', function(){

    let targetType = $(this).data('type');
    let targetId   = $(this).data('id');
    let voteValue  = $(this).data('value');

    $.ajax({
        url: "ajax/vote.php",
        method: "POST",
        data: {
            target_type: targetType,
            target_id: targetId,
            vote_value: voteValue
        },
        success: function(response){
            let data = JSON.parse(response);

            if (data.error === 'not_logged_in') {
                alert("Please login to vote.");
                return;
            }

            $("#likes-" + targetType + "-" + targetId).text(data.likes);
            $("#dislikes-" + targetType + "-" + targetId).text(data.dislikes);
        }
    });

});
</script>

</body>
</html>
