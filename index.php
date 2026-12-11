<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php';

function response($status, $message) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message
    ]);
    exit;
}

if (isset($_POST['action'])) {

    $action = $_POST['action'];

    // REGISTER
    if ($action === 'register') {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $courses = $_POST['courses'] ?? [];

        if (strlen($name) < 3) {
            response(false, 'Name must have at least 3 characters');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            response(false, 'Invalid email');
        }

        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            response(false, 'Invalid phone number');
        }

        if (strlen($password) < 8) {
            response(false, 'Password must have 8 characters');
        }

        if (!is_array($courses) || count($courses) === 0) {
            response(false, 'Select at least one course');
        }

        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            response(false, 'Email already exists');
        }

        // Image upload
        $fileName = null;

        if (isset($_FILES['profile_pic']) &&
            $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {

            $file = $_FILES['profile_pic'];

            if ($file['size'] > 2 * 1024 * 1024) {
                response(false, 'Image must be under 2 MB');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $types = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($types[$mime])) {
                response(false, 'Invalid image format');
            }

            if (!is_dir('uploads')) {
                mkdir('uploads', 0755, true);
            }

            $fileName = bin2hex(random_bytes(16))
                      . '.' . $types[$mime];

            if (!move_uploaded_file(
                $file['tmp_name'],
                'uploads/' . $fileName
            )) {
                response(false, 'Image upload failed');
            }
        }

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "INSERT INTO users
                (name, email, phone, password, profile_pic)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $name,
                $email,
                $phone,
                $hashedPassword,
                $fileName
            );

            $stmt->execute();

            $userId = $conn->insert_id;

            $courseStmt = $conn->prepare(
                "INSERT INTO user_courses (user_id, course_id)
                 SELECT ?, id FROM courses WHERE id = ?"
            );

            foreach ($courses as $courseId) {
                $courseId = (int)$courseId;

                $courseStmt->bind_param(
                    "ii",
                    $userId,
                    $courseId
                );

                $courseStmt->execute();

                if ($courseStmt->affected_rows !== 1) {
                    throw new Exception('Invalid course selected');
                }
            }

            $conn->commit();

            response(true, 'Registration successful');

        } catch (Throwable $e) {
            $conn->rollback();

            if ($fileName && file_exists('uploads/' . $fileName)) {
                unlink('uploads/' . $fileName);
            }

            response(false, 'Registration failed');
        }
    }

    // LOGIN
    if ($action === 'login') {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare(
            "SELECT id, password FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];

            response(true, 'Login successful');
        }

        response(false, 'Invalid email or password');
    }

    // UPDATE PROFILE
    if ($action === 'update') {

        if (!isset($_SESSION['user_id'])) {
            response(false, 'Please login first');
        }

        $userId = $_SESSION['user_id'];
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (strlen($name) < 3 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !preg_match('/^[0-9]{10}$/', $phone)) {
            response(false, 'Please enter valid details');
        }

        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ?"
        );
        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            response(false, 'Email already exists');
        }

        $stmt = $conn->prepare(
            "UPDATE users SET name=?, email=?, phone=? WHERE id=?"
        );

        $stmt->bind_param(
            "sssi",
            $name,
            $email,
            $phone,
            $userId
        );

        $stmt->execute();

        response(true, 'Profile updated successfully');
    }

    // LOGOUT
    if ($action === 'logout') {

        $_SESSION = [];
        session_destroy();

        response(true, 'Logged out successfully');
    }

    response(false, 'Invalid action');
}
?>

<?php

$user = null;
$userCourses = [];

if (isset($_SESSION['user_id'])) {

    $id = $_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT id, name, email, phone, profile_pic
         FROM users WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        $stmt = $conn->prepare(
            "SELECT c.course_name
             FROM user_courses uc
             JOIN courses c ON c.id = uc.course_id
             WHERE uc.user_id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $userCourses[] = $row['course_name'];
        }
    }
}

$courses = $conn->query(
    "SELECT id, course_name FROM courses"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student CRUD</title>
</head>
<body>

<?php if ($user): ?>

    <h2>Welcome, <?= htmlspecialchars($user['name']) ?></h2>

    <?php if ($user['profile_pic']): ?>
        <img src="uploads/<?= htmlspecialchars($user['profile_pic']) ?>"
             width="100" alt="Profile picture">
    <?php endif; ?>

    <h3>Dashboard</h3>

    <p>Name: <?= htmlspecialchars($user['name']) ?></p>
    <p>Email: <?= htmlspecialchars($user['email']) ?></p>
    <p>Phone: <?= htmlspecialchars($user['phone']) ?></p>

    <p>Courses:
        <?= htmlspecialchars(implode(', ', $userCourses)) ?>
    </p>

    <h3>Edit Profile</h3>

    <form class="ajaxForm">

        <input type="hidden" name="action" value="update">

        <input type="text" name="name"
               value="<?= htmlspecialchars($user['name']) ?>"
               required>

        <input type="email" name="email"
               value="<?= htmlspecialchars($user['email']) ?>"
               required>

        <input type="text" name="phone"
               value="<?= htmlspecialchars($user['phone']) ?>"
               required>

        <button type="submit">Update Profile</button>

    </form>

    <br>

    <form class="ajaxForm">
        <input type="hidden" name="action" value="logout">
        <button type="submit">Logout</button>
    </form>

<?php else: ?>

    <h2>Student Registration</h2>

    <form class="ajaxForm" enctype="multipart/form-data">

        <input type="hidden" name="action" value="register">

        <input type="text" name="name"
               placeholder="Name" required>

        <br><br>

        <input type="email" name="email"
               placeholder="Email" required>

        <br><br>

        <input type="text" name="phone"
               placeholder="Phone number" required>

        <br><br>

        <input type="password" name="password"
               placeholder="Password" required>

        <br><br>

        <select name="courses[]" multiple required>
            <?php while ($course = $courses->fetch_assoc()): ?>

                <option value="<?= (int)$course['id'] ?>">
                    <?= htmlspecialchars($course['course_name']) ?>
                </option>

            <?php endwhile; ?>
        </select>

        <br><br>

        <input type="file" name="profile_pic"
               accept="image/jpeg,image/png,image/webp">

        <br><br>

        <button type="submit">Register</button>

    </form>

    <hr>

    <h2>Login</h2>

    <form class="ajaxForm">

        <input type="hidden" name="action" value="login">

        <input type="email" name="email"
               placeholder="Email" required>

        <br><br>

        <input type="password" name="password"
               placeholder="Password" required>

        <br><br>

        <button type="submit">Login</button>

    </form>

<?php endif; ?>

<script src="app.js"></script>

</body>
</html>