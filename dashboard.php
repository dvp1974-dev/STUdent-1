<?php

require_once './config/config.php';
check_login('dashboard');

// 1. توليد توكن الحماية CSRF إذا لم يكن موجوداً
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

// دالة مساعدة للتحقق من التوكن
function verify_csrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("خطأ أمني: طلب غير مصرح به (CSRF)");
    }
}

// تعديل كلمة المرور الخاصة
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_own_password'])) {
    verify_csrf();
    $new_password = $_POST['new_own_password'];
    $current_username = $_SESSION['username'];

    if (!empty($new_password)) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        try {
            // تحديث في الجدولين لضمان الشمولية
            $update_dashboard = $conn->prepare("UPDATE dashboard_admins SET password = ? WHERE username = ?");
            $update_dashboard->execute([$password_hash, $current_username]);

            $update_admins = $conn->prepare("UPDATE admins SET password = ? WHERE username = ?");
            $update_admins->execute([$password_hash, $current_username]);

            $success = 'تم تغيير كلمة المرور الخاصة بك بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ أثناء التحديث'; // لا تظهري $e->getMessage() للمستخدم في الإنتاج
        }
    }
}

// حذف مسؤول (تحويله من GET إلى POST للأمان)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete_admin'])) {
    verify_csrf();
    // حماية إضافية: التأكد أن المستخدم الحالي "مدير نظام" وليس "مسؤول كلية"
    if ($_SESSION['role'] !== 'super_admin') { // افترضي وجود role في الجلسة
        $error = "ليس لديك صلاحية الحذف";
    } else {
        $admin_id = $_POST['admin_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            $success = 'تم حذف المسؤول بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ أثناء الحذف';
        }
    }
}

// ... بقية استعلامات الإحصائيات (تبقى كما هي لأنها آمنة باستخدام prepare)

 //   } else {
   //     $error = 'كلمة المرور الجديدة لا يمكن أن تكون فارغة';
   // }
//}

// منطق تعديل كلمة مرور المسؤولين (من قبل المدير)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_admin_password'])) {
    $admin_id = $_POST['admin_id'];
    $new_password = $_POST['new_password'];
    
    if (!empty($new_password)) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$password_hash, $admin_id]);
            $success = 'تم تعديل كلمة المرور بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ: ' . $e->getMessage();
        }
    } else {
        $error = 'كلمة المرور لا يمكن أن تكون فارغة';
    }
}

 // إضافة مسؤول كلية جديد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $username = clean_input($_POST['username']);
    $name = clean_input($_POST['name']); // تم جلب الاسم
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $faculty_id = $_POST['faculty_id'];
    
    // التحقق من وجود اسم المستخدم
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->fetch()) {
        $error = 'اسم المستخدم أو البريد الإلكتروني موجود مسبقاً';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            // التصحيح: إضافة $name في الترتيب الصحيح (بعد username)
            $stmt = $conn->prepare("INSERT INTO admins (username, name, email, password, faculty_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $name, $email, $password_hash, $faculty_id]);
            $success = 'تم إضافة المسؤول بنجاح';
        } catch(PDOException $e) {
            $error = 'حدث خطأ: ' . $e->getMessage();
        }
    }
}
 
 
 
 

// حذف مسؤول
if (isset($_GET['delete_admin'])) {
    $admin_id = $_GET['delete_admin'];
    try {
        $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$admin_id]);
        $success = 'تم حذف المسؤول بنجاح';
    } catch(PDOException $e) {
        $error = 'حدث خطأ: ' . $e->getMessage();
    }
}

// جلب بيانات المستخدم الحالي للملف الشخصي
 $current_username = $_SESSION['username'];
 $stmt_me = $conn->prepare("SELECT * FROM dashboard_admins WHERE username = ?");
 $stmt_me->execute([$current_username]);
 $my_profile = $stmt_me->fetch();

// إذا لم يجده في جدول dashboard_admins، يبحث في admins
if (!$my_profile) {
    $stmt_me = $conn->prepare("SELECT a.*, f.name_ar as faculty_name FROM admins a LEFT JOIN faculties f ON a.faculty_id = f.id WHERE a.username = ?");
    $stmt_me->execute([$current_username]);
    $my_profile = $stmt_me->fetch();
    $user_role = 'مسؤول كلية';
} else {
    $user_role = 'مدير النظام';
}

// جلب جميع المسؤولين
 $admins_stmt = $conn->query("SELECT a.*, f.name_ar as faculty_name FROM admins a JOIN faculties f ON a.faculty_id = f.id ORDER BY a.created_at DESC");
 $admins = $admins_stmt->fetchAll();

// جلب الكليات
 $faculties_stmt = $conn->query("SELECT * FROM faculties ORDER BY name_ar");
 $faculties = $faculties_stmt->fetchAll();

// إحصائيات عامة
 $total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch()['count'];
 $total_admins = $conn->query("SELECT COUNT(*) as count FROM admins")->fetch()['count'];
 $pending_requests = $conn->query("SELECT COUNT(*) as count FROM students WHERE processing_status = 'pending'")->fetch()['count'];
 $approved_requests = $conn->query("SELECT COUNT(*) as count FROM students WHERE processing_status = 'approved'")->fetch()['count'];

// إحصائيات حسب الكلية

 // ... (الكود السابق قبل جلب الإحصائيات) ...

// إحصائيات حسب الكلية
$faculty_stats_stmt = $conn->query("
    SELECT f.id, 
           f.name_ar, 
           COUNT(s.id) as total_students,
           SUM(CASE WHEN s.processing_status = 'pending' THEN 1 ELSE 0 END) as pending,
           SUM(CASE WHEN s.processing_status = 'pending' AND s.created_at <= NOW() - INTERVAL 72 HOUR THEN 1 ELSE 0 END) as late_pending,
           SUM(CASE WHEN s.processing_status = 'approved' THEN 1 ELSE 0 END) as approved
    FROM faculties f
    LEFT JOIN students s ON f.id = s.faculty_id
    GROUP BY f.id, f.name_ar
    ORDER BY f.name_ar
");
$faculty_stats = $faculty_stats_stmt->fetchAll();

// ... (باقي الكود بعد الإحصائيات) ...
 

 
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الرئيسية</title>
    <link rel="icon" type="image/x-icon" href="../public/images/logi.ico">
    <link rel="stylesheet" href="assets/css/style.css">
  
</head>
<body>
    <div class="navbar">
        <div class="container">
            <div class="nav-content">
                <!-- هنا تمت إضافة صورة الملف الشخصي بجانب العنوان -->
                <div style="display: flex; align-items: center;">
                    <div class="profile-trigger" onclick="openProfileModal()" title="الملف الشخصي">
                        <!-- عرض أول حرف من اسم المستخدم كأيقونة -->
                        <?php echo mb_substr($_SESSION['username'], 0, 2); ?>
                    </div>
                    <h2>🎯 لوحة التحكم الرئيسية </h2>
                </div>
                
                <div class="nav-links">
                    <span>مرحباً، <?php echo $_SESSION['username']; ?></span>
                    <a href="logout.php" class="btn btn-danger">تسجيل الخروج</a>
                    <a href="./import_excel/index.php" class="btn btn-primary">import_excel</a> 
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- الإحصائيات العامة -->
		<h2 class="nav-content">🏛️ إحصائيات الكليات</h2>
<div class="table-container">
    <table class="students-table">
        <thead>
            <tr>
                <th>الكلية</th>
                <th>إجمالي الطلاب</th>
                <th>قيد الانتظار</th>
                <th>طلبات متأخرة</th>
                <th>مقبول</th>
                <th>عرض التفاصيل</th>
            </tr>
        </thead>
        <tbody>
		
			
            <?php foreach ($faculty_stats as $stat): 
                // جلب طلاب هذه الكلية تحديداً لعرضهم في القائمة التفاعلية
                $f_id = $stat['id']; // تأكد أن الاستعلام الأصلي يجلب f.id باسم id
                $students_stmt = $conn->prepare("SELECT * FROM students WHERE faculty_id = ?");
                $students_stmt->execute([$f_id]);
                $faculty_students = $students_stmt->fetchAll();
            ?>
            <tr class="faculty-row" onclick="toggleFacultyDetails(<?php echo $f_id; ?>)">
                <td><strong><?php echo $stat['name_ar']; ?></strong></td>
                <td><?php echo $stat['total_students']; ?></td>
                <td><span class="badge badge-pending"><?php echo $stat['pending']; ?></span></td>
                <td>
                    <?php if ($stat['late_pending'] > 0): ?>
                        <span class="badge-late"><?php echo $stat['late_pending']; ?></span>
                    <?php else: ?>
                        <span class="badge-zero">0</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-approved"><?php echo $stat['approved']; ?></span></td>
                <td><button class="btn-toggle">▼</button></td>
				
            </tr>
            <tr id="details-<?php echo $f_id; ?>" class="details-row" style="display: none;">
                <td colspan="6">
                    <div class="inner-table-wrapper">
                        <table class="inner-table">
                            <thead>
                                <tr>
                                    <th>الرقم</th>
                                    <th>الاسم</th>
                                    <th>البريد الإلكتروني</th>
                                    <th>الهاتف</th>
                                    <th>سنة البكالوريا</th>
                                    <th>رقم البكالوريا</th>
                                    <th>نظام الدراسة</th>
                                    <th>الحالة</th>
                                    <th>تاريخ التسجيل</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($faculty_students) > 0): ?>
                                    <?php foreach ($faculty_students as $index => $student): 
                                        $status_class = ($student['processing_status'] == 'approved') ? 'badge-approved' : 'badge-pending';
                                        $status_text = ($student['processing_status'] == 'approved') ? 'مقبول' : 'قيد الانتظار';
                                    ?>
                                    <tr>
                                        <td><?php echo ($index + 1); ?></td>
                                        <td><?php echo htmlspecialchars($student['prenom_ar'] . ' ' . $student['nom_ar']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($student['bac_year']); ?></td>
                                        <td><?php echo htmlspecialchars($student['bac_number']); ?></td>
                                        <td><?php echo htmlspecialchars($student['study_system']); ?></td>
                                        <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                        <td><?php echo date('Y-m-d', strtotime($student['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center">لا يوجد طلاب في هذه الكلية</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
			
			
			
			
			
			
			
			
			
			
			
			
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
		
	
        
        <!-- إدارة المسؤولين (قابل للطي) -->
        <div class="section-header" onclick="toggleAdminSection()" style="cursor: pointer; display: flex; justify-content: space-between; align-items: center; background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 10px; border: 1px solid #e9ecef;">
            <h2 style="margin: 0; font-size: 1.25rem;">👨‍💼 إدارة مسؤولي الكليات</h2>
            <span id="admin-toggle-icon" style="font-size: 24px; font-weight: bold; color: #333;">☰</span>
        </div>
        
        <div id="admin-content-wrapper" style="display: none; margin-bottom: 20px;">
            <button class="btn btn-primary mb-3" onclick="openAddAdminModal()">➕ إضافة مسؤول جديد</button>
            <div class="table-container">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>اسم المستخدم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الكلية</th>
                            <th>تاريخ الإنشاء</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($admins) > 0): ?>
                            <?php foreach ($admins as $index => $admin): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo $admin['username']; ?></td>
                                <td><?php echo $admin['email']; ?></td>
                                <td><?php echo $admin['faculty_name']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($admin['created_at'])); ?></td>
                                <td>
								
																							
								
								
                                    <button class="btn btn-sm btn-warning" onclick="openEditPasswordModal(<?php echo $admin['id']; ?>, '<?php echo $admin['username']; ?>')">تعديل كلمة المرور</button>
                                    <a href="?delete_admin=<?php echo $admin['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المسؤول؟')">حذف</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">لا يوجد مسؤولون</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- نافذة الملف الشخصي (جديدة) -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeProfileModal()">&times;</span>
            <h2 style="text-align:center; margin-bottom: 20px;">👤 الملف الشخصي</h2>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <div class="profile-info-row">
                    <span class="profile-info-label">اسم المستخدم:</span>
                    <span><?php echo htmlspecialchars($my_profile['username'] ?? ''); ?></span>
                </div>
                <div class="profile-info-row">
                    <span class="profile-info-label">الصلاحية:</span>
                    <span><?php echo $user_role; ?></span>
                </div>
                <?php if ($user_role == 'مسؤول كلية'): ?>
                <div class="profile-info-row">
                    <span class="profile-info-label">الكلية:</span>
                    <span><?php echo htmlspecialchars($my_profile['faculty_name'] ?? 'غير محدد'); ?></span>
                </div>
                <div class="profile-info-row">
                    <span class="profile-info-label">البريد الإلكتروني:</span>
                    <span><?php echo htmlspecialchars($my_profile['email'] ?? ''); ?></span>
                </div>
                <?php endif; ?>
                <div class="profile-info-row" style="border:none;">
                    <span class="profile-info-label">تاريخ الإنشاء:</span>
                    <span><?php echo date('Y-m-d', strtotime($my_profile['created_at'])); ?></span>
                </div>
            </div>

            <h3 style="margin-bottom: 15px;">🔐 تغيير كلمة المرور</h3>
            <form method="POST">
			
			<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
			
                <input type="hidden" name="change_own_password" value="1">
                
                <div class="form-group">
                    <label>كلمة المرور الجديدة</label>
                    <input type="text" name="new_own_password" required class="form-control" placeholder="أدخل كلمة المرور الجديدة">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">حفظ كلمة المرور</button>
                </div>
            </form>
        </div>
    </div>

    <!-- نافذة إضافة مسؤول -->
    <div id="addAdminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddAdminModal()">&times;</span>
            <h2>إضافة مسؤول كلية جديد</h2>
            <form method="POST">
                <input type="hidden" name="add_admin" value="1">
                
                <div class="form-group">
                    <label>اسم المستخدم *</label>
                    <input type="text" name="username" required class="form-control">
                </div>
				
				<div class="form-group">
                    <label> الاسم و اللقب *</label>
                    <input type="text" name="name" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label>البريد الإلكتروني *</label>
                    <input type="email" name="email" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label>كلمة المرور *</label>
                    <input type="text" name="password" id="new_password" required class="form-control">
                    <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="generateNewPassword()">توليد كلمة مرور</button>
                </div>
                
                <div class="form-group">
                    <label>الكلية *</label>
                    <select name="faculty_id" required class="form-control">
                        <option value="">اختر الكلية</option>
                        <?php foreach ($faculties as $faculty): ?>
                            <option value="<?php echo $faculty['id']; ?>"><?php echo $faculty['name_ar']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">حفظ</button>
                    <button type="button" class="btn btn-secondary" onclick="closeAddAdminModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- نافذة تعديل كلمة المرور -->
    <div id="editPasswordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditPasswordModal()">&times;</span>
            <h2>تعديل كلمة المرور</h2>
            <form method="POST">
                <input type="hidden" name="update_admin_password" value="1">
                <input type="hidden" name="admin_id" id="edit_admin_id">
                
                <div class="form-group">
                    <label>اسم المستخدم:</label>
                    <input type="text" id="edit_username_display" class="form-control" readonly style="background:#f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label>كلمة المرور الجديدة *</label>
                    <input type="text" name="new_password" id="edit_new_password" required class="form-control">
                    <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="generateEditPassword()">توليد كلمة مرور عشوائية</button>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('هل أنت متأكد من التعديل؟')">تعديل كلمة المرور</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditPasswordModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- استدعاء ملف الجافاسكريبت -->
    <script src="./assets/js/dashboard.js"></script>
    <!-- كود جافاسكريبت خاص بالنافذة الجديدة -->
   
</body>
</html>