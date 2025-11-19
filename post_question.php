<?php
session_start();
include 'includes/config.php';

//Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];

    if (!empty($title) && !empty($description)) {
        try {
            $stmt = $conn->prepare("INSERT INTO questions (user_id, title, description) VALUES (:user_id, :title, :description)");
            $stmt->execute([
                ':user_id' => $user_id,
                ':title' => $title,
                ':description' => $description
            ]);
            $message = "Question posted successfully!";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Post the Question</title>
</head>
<body>

<h2>Post a New Question</h2>

<?php if (!empty($message)): ?>
    <p><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<form method="POST" action="">
    <label>Title:</label><br>
    <input type="text" name="title" required><br><br>

    <label>Description:</label><br>
    <textarea name="description" rows="5" cols="50" required></textarea><br><br>

    <button type="submit">Post Question</button>
</form>

<p><a href="index.php"> Back to Home</a></p>

</body>
</html>
