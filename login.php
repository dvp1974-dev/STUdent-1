<?php
require_once './config/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    $user_type = $_POST['user_type'];
    
    if ($user_type == 'dashboard') {
        // تسجيل دخول المسؤول الرئيسي
        $stmt = $conn->prepare("SELECT * FROM dashboard_admins WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = 'dashboard';
            header("Location: dashboard.php");
            exit();
        }
    } elseif ($user_type == 'admin') {
        // تسجيل دخول مسؤول الكلية
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['faculty_id'] = $user['faculty_id'];
            $_SESSION['user_type'] = 'admin';
            header("Location: admin_panel.php");
            exit();
        }
    } elseif ($user_type == 'student') {
        // تسجيل دخول الطالب
        $stmt = $conn->prepare("SELECT * FROM students WHERE email = ? AND processing_status = 'approved'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['user_type'] = 'student';
            header("Location: student_panel.php");
            exit();
        }
    }
    
    $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام طلب البريد الإلكتروني</title>
	<link rel="icon" type="image/x-icon" href="../public/images/logi.ico">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="logo">
                <h1>🎓</h1>
            </div>
            <h2>تسجيل الدخول</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>نوع المستخدم:</label>
                    <select name="user_type" required class="form-control">
					    <option value="dashboard">مسؤول النظام</option>
                        <option value="admin">مسؤول كلية</option>
                        <!--
						<option value="student">   طالب </option>  
 						-->
                    </select>
                </div>
                
                <div class="form-group">
                    <label>اسم المستخدم  :</label>
                    <input type="text" name="username" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label>كلمة المرور:</label>
                    <input type="password" name="password" required class="form-control">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">دخول</button>
            </form>
            
            <div class="register-link">
                <p>ليس لديك حساب؟ </p>
            </div>
        </div>
    </div>
</body>
</html>
