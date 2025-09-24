<?php
// index.php - Sistema simples de Lista de Tarefas (PHP + MySQL + PDO + Ajax)

// Configurações do banco de dados
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'todo_app_db';

try {
    $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}

// Cria tabela se não existir
$pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    is_done TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Processamento Ajax
if (isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];

    if ($action === 'list') {
        $stmt = $pdo->query("SELECT * FROM tasks ORDER BY created_at DESC");
        echo json_encode($stmt->fetchAll());
        exit;
    }

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($title === '') { echo json_encode(['error'=>'Título obrigatório']); exit; }
        $stmt = $pdo->prepare("INSERT INTO tasks (title, description) VALUES (?, ?)");
        $stmt->execute([$title, $description]);
        echo json_encode(['success'=>true]);
        exit;
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE tasks SET is_done = 1 - is_done WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM tasks WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true]);
        exit;
    }
}
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lista de Tarefas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .task-done { text-decoration: line-through; opacity: 0.6; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="card mb-3">
        <div class="card-header">Nova Tarefa</div>
        <div class="card-body">
            <form id="taskForm">
                <input type="text" name="title" class="form-control mb-2" placeholder="Título" required>
                <textarea name="description" class="form-control mb-2" placeholder="Descrição"></textarea>
                <button class="btn btn-primary"><i class="fa fa-plus"></i> Adicionar</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Lista de Tarefas</div>
        <div class="card-body p-0">
            <table class="table mb-0" id="tasksTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Descrição</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function loadTasks(){
    $.getJSON('?action=list', function(data){
        const tbody = $('#tasksTable tbody').empty();
        data.forEach(task => {
            tbody.append(`
                <tr>
                    <td>${task.id}</td>
                    <td class="${task.is_done==1 ? 'task-done' : ''}">${task.title}</td>
                    <td>${task.description || ''}</td>
                    <td>${task.is_done==1 ? '<span class="badge bg-success">Feito</span>' : '<span class="badge bg-secondary">Pendente</span>'}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-success" onclick="toggleTask(${task.id})"><i class="fa fa-check"></i></button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteTask(${task.id})"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>
            `);
        });
    });
}

$('#taskForm').submit(function(e){
    e.preventDefault();
    $.post('?action=add', $(this).serialize(), function(){
        $('#taskForm')[0].reset();
        loadTasks();
    });
});

function toggleTask(id){ $.post('?action=toggle', {id}, loadTasks); }
function deleteTask(id){ if(confirm('Excluir?')) $.post('?action=delete', {id}, loadTasks); }

$(loadTasks);
</script>
</body>
</html>
