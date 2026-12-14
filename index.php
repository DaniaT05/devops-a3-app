<?php
mysqli_report(MYSQLI_REPORT_OFF);
$host = getenv('DB_HOST') ?: 'db';
$user = getenv('DB_USER') ?: 'appuser';
$pass = getenv('DB_PASS') ?: 'apppass123';
$name = getenv('DB_NAME') ?: 'tasksdb';

$conn = null;
for ($i = 0; $i < 20; $i++) {
    $conn = new mysqli($host, $user, $pass, $name);
    if (!$conn->connect_errno) { break; }
    sleep(1);
}
if ($conn->connect_errno) {
    http_response_code(500);
    die('Database connection failed.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $priority = $_POST['priority'] ?? 'Medium';
        if ($title === '') {
            $error = 'Title is required.';
        } elseif (strlen($title) > 100) {
            $error = 'Title is too long (max 100 characters).';
        } elseif (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
            $error = 'Invalid priority.';
        } else {
            $stmt = $conn->prepare('INSERT INTO tasks (title, priority) VALUES (?, ?)');
            $stmt->bind_param('ss', $title, $priority);
            $stmt->execute();
            header('Location: index.php');
            exit;
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare('UPDATE tasks SET done = 1 - done WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: index.php');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: index.php');
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare('SELECT id, title, priority, done FROM tasks WHERE title LIKE ? ORDER BY id DESC');
    $stmt->bind_param('s', $like);
} else {
    $stmt = $conn->prepare('SELECT id, title, priority, done FROM tasks ORDER BY id DESC');
}
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Dania's Task Tracker</title>
<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 30px auto; }
table { border-collapse: collapse; width: 100%; margin-top: 10px; }
th, td { border: 1px solid #ccc; padding: 6px 10px; text-align: left; }
.error { color: #b00020; margin: 8px 0; }
form.inline { display: inline; }
</style>
</head>
<body>
<h1 id="page-title">Dania's Task Tracker</h1>
<p id="student-info">Dania Taj - FA23-BDS-007</p>

<form id="add-form" method="POST" action="index.php">
    <input type="hidden" name="action" value="add">
    <input type="text" id="title" name="title" placeholder="New task title">
    <select id="priority" name="priority">
        <option>Low</option>
        <option selected>Medium</option>
        <option>High</option>
    </select>
    <button type="submit" id="add-btn">Add Task</button>
</form>
<?php if ($error !== ''): ?>
<div id="error" class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form id="search-form" method="GET" action="index.php" style="margin-top:15px;">
    <input type="text" id="q" name="q" placeholder="Search tasks" value="<?= htmlspecialchars($q) ?>">
    <button type="submit" id="search-btn">Search</button>
</form>

<p id="task-count">Total tasks: <?= count($tasks) ?></p>
<table id="task-table">
<thead><tr><th>Title</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($tasks as $t): ?>
<tr class="task-row">
    <td class="task-title"><?= htmlspecialchars($t['title']) ?></td>
    <td class="task-priority"><?= htmlspecialchars($t['priority']) ?></td>
    <td class="task-status"><?= $t['done'] ? 'Done' : 'Pending' ?></td>
    <td>
        <form class="inline" method="POST" action="index.php">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit" class="toggle-btn">Toggle</button>
        </form>
        <form class="inline" method="POST" action="index.php">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button type="submit" class="delete-btn">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if (count($tasks) === 0): ?>
<p id="empty-msg">No tasks found.</p>
<?php endif; ?>
</body>
</html>