<?php
require_once 'config.php';
function sanitize_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
function validate_data($data) {
    $errors = [];
    if (empty($data['position'])) {
        $errors[] = "Поле 'Должность' обязательно для заполнения";
    } elseif (strlen($data['position']) > 100) {
        $errors[] = "Поле 'Должность' не должно превышать 100 символов";
    }
    if (empty($data['applicant_name'])) {
        $errors[] = "Поле 'ФИО соискателя' обязательно для заполнения";
    } elseif (strlen($data['applicant_name']) > 100) {
        $errors[] = "Поле 'ФИО соискателя' не должно превышать 100 символов";
    }
    if (!isset($_FILES['cv_file']) || $_FILES['cv_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Необходимо загрузить файл резюме";
    } else {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['cv_file']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Недопустимый формат файла. Разрешены только PDF, DOC, DOCX";
        }
        
        // Проверка размера файла (максимум 5MB)
        if ($_FILES['cv_file']['size'] > 5 * 1024 * 1024) {
            $errors[] = "Размер файла не должен превышать 5MB";
        }
    }
    if (empty($data['cover_letter'])) {
        $errors[] = "Поле 'Сопроводительное письмо' обязательно для заполнения";
    } elseif (strlen($data['cover_letter']) > 65535) {
        $errors[] = "Сопроводительное письмо слишком длинное";
    }
    
    return $errors;
}
function upload_file($file) {
    $upload_dir = 'uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Генерируем уникальное имя файла
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return $file_path;
    }
    
    return false;
}

// Проверяем, что форма была отправлена методом POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: form.html');
    exit;
}

// Получаем данные из формы
$position = trim($_POST['position'] ?? '');
$applicant_name = trim($_POST['applicant_name'] ?? '');
$cover_letter = trim($_POST['cover_letter'] ?? '');

// Валидация данных
$errors = validate_data([
    'position' => $position,
    'applicant_name' => $applicant_name,
    'cover_letter' => $cover_letter
]);

// Если есть ошибки валидации, выводим их
if (!empty($errors)) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Ошибки валидации</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background-color: #f8f9fa; }
            .error-container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="error-container">
                <h2 class="text-danger mb-4">Обнаружены ошибки в форме:</h2>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo sanitize_output($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="text-center">
                    <a href="form.html" class="btn btn-primary">Вернуться к форме</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Загружаем файл резюме
$cv_path = upload_file($_FILES['cv_file']);
if (!$cv_path) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Ошибка загрузки файла</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="alert alert-danger text-center">
                <h4>Ошибка загрузки файла резюме</h4>
                <p>Не удалось загрузить файл. Попробуйте еще раз.</p>
                <a href="form.html" class="btn btn-primary">Вернуться к форме</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Подготавливаем данные для вставки в базу данных
$position = $mysqli->real_escape_string($position);
$applicant_name = $mysqli->real_escape_string($applicant_name);
$cover_letter = $mysqli->real_escape_string($cover_letter);
$cv_link = $mysqli->real_escape_string($cv_path);

// SQL-запрос для вставки данных
$sql = "INSERT INTO job_application (position, applicant_name, cv_link, cover_letter) 
        VALUES ('$position', '$applicant_name', '$cv_link', '$cover_letter')";

// Выполняем запрос
if ($mysqli->query($sql) === TRUE) {
    $success_message = "Заявка успешно отправлена! Ваши данные сохранены .";
    $show_success = true;
} else {
    $error_message = "Ошибка при сохранении данных: " . $mysqli->error;
    $show_success = false;
}

// Закрываем соединение с базой данных
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $show_success ? 'Успешно!' : 'Ошибка'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .result-container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="result-container text-center">
            <?php if ($show_success): ?>
                <div class="alert alert-success">
                    <h4 class="alert-heading">Успешно!</h4>
                    <p><?php echo sanitize_output($success_message); ?></p>
                    <hr>
                    <p class="mb-0">Ваша заявка была успешно обработана и сохранена в базе данных.</p>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <h4 class="alert-heading">Ошибка!</h4>
                    <p><?php echo sanitize_output($error_message); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="mt-4">
                <a href="form.html" class="btn btn-primary me-2">Отправить еще одну заявку</a>
            </div>
        </div>
    </div>
</body>
</html>
