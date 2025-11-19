<?php
session_start();
include 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

// qstn with vote count
$stmt = $conn->query("
    SELECT q.id, q.title, q.created_at, u.username,

        (SELECT COUNT(*) FROM votes v 
            WHERE v.target_type='question' 
            AND v.target_id=q.id 
            AND v.vote_value=1
        ) AS likes,

        (SELECT COUNT(*) FROM votes v 
            WHERE v.target_type='question' 
            AND v.target_id=q.id 
            AND v.vote_value=-1
        ) AS dislikes

    FROM questions q
    JOIN users u ON q.user_id = u.id
    ORDER BY q.created_at DESC
");
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Q&A Forum</title>
</head>
<body>

<h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>

<input type="text" id="search" placeholder="Search questions...">
<hr>

<div style="display: flex; align-items: flex-start;">

    <!-- Left Sidebar -->
    <div style="width: 20%; padding-right: 20px; border-right: 1px solid #ccc;">
        <h3>Dashboard</h3>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="post_question.php">Add Question</a></li>
            <li><a href="auth/logout.php">Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div style="width: 80%; padding-left: 20px;">
        <h3>New Questions</h3>

        <div id="question-list">
            <?php if (count($questions) > 0): ?>
                <ul>
                    <?php foreach ($questions as $q): ?>
                        <li>
                            <a href="question.php?id=<?php echo $q['id']; ?>">
                                <?php echo htmlspecialchars($q['title']); ?>
                            </a>
                            <br>

                            <!-- Voting Buttons With Preloaded Counts -->
                            <button class="vote-btn" 
                                    data-type="question" 
                                    data-id="<?php echo $q['id']; ?>" 
                                    data-value="1">👍</button>

                            <span id="likes-question-<?php echo $q['id']; ?>">
                                <?php echo $q['likes']; ?>
                            </span>

                            <button class="vote-btn" 
                                    data-type="question" 
                                    data-id="<?php echo $q['id']; ?>" 
                                    data-value="-1">👎</button>

                            <span id="dislikes-question-<?php echo $q['id']; ?>">
                                <?php echo $q['dislikes']; ?>
                            </span>
                            <br>

                            <small>
                                Posted by <?php echo htmlspecialchars($q['username']); ?> 
                                on <?php echo htmlspecialchars($q['created_at']); ?>
                            </small>
                        </li>
                        <hr>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No questions found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>

// AJAX Search
$(document).ready(function(){
    let timer;

    $("#search").on("keyup", function(){
        clearTimeout(timer);
        var query = $(this).val();

        timer = setTimeout(function(){
            $.ajax({
                url: "ajax/search.php",
                method: "POST",
                data: { search: query },
                success: function(data){
                    $("#question-list").html(data);
                }
            });
        }, 300);
    });
});

// AJAX Voting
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

            // Update counts
            $("#likes-" + targetType + "-" + targetId).text(data.likes);
            $("#dislikes-" + targetType + "-" + targetId).text(data.dislikes);
        }
    });

});
</script>

</body>
</html>
