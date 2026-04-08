<?php
require_once './config/config.php';
check_login('admin');

$success = '';
$error = '';

// معالجة تحديث حالة الطلب
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $student_id = $_POST['student_id'];
    $new_status = $_POST['status'];
    $compte = isset($_POST['compte']) ? clean_input($_POST['compte']) : '';
    $password_plain = isset($_POST['password']) ? $_POST['password'] : '';
    
    try {
        $update_data = ['status' => $new_status];
        $sql = "UPDATE students SET processing_status = ?";
        $params = [$new_status];
        
        if ($new_status == 'approved' && !empty($compte) && !empty($password_plain)) {
            $password_hash = password_hash($password_plain, PASSWORD_DEFAULT);
            $sql .= ", compte = ?, password = ?, email_status = 'sent'";
            $params[] = $compte;
            $params[] = $password_hash;
        }
        
        $sql .= " WHERE id = ? AND faculty_id = ?";
        $params[] = $student_id;
        $params[] = $_SESSION['faculty_id'];
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        // إرسال بريد إلكتروني
        if ($new_status == 'approved' && !empty($compte) && !empty($password_plain)) {
            $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch();
            
            $subject = "تم قبول طلب البريد الإلكتروني";
            $message = "
                <html dir='rtl'>
                <body style='font-family: Arial, sans-serif;'>
                    <h2>مرحباً {$student['prenom_ar']} {$student['nom_ar']}</h2>
                    <p>نود إعلامك بأنه تم قبول طلب فتح حساب البريد الإلكتروني الخاص بك.</p>
                    <h3>معلومات الحساب:</h3>
                    <p><strong>اسم المستخدم:</strong> {$compte}</p>
                    <p><strong>كلمة المرور:</strong> {$password_plain}</p>
                    <p><strong>البريد الإلكتروني:</strong> {$student['email']}</p>
                    <p>يرجى تغيير كلمة المرور بعد تسجيل الدخول لأول مرة.</p>
                    <hr>
                    <p>مع تحيات إدارة الجامعة</p>
                </body>
                </html>
            ";
            
            send_email($student['email'], $subject, $message);
        }
        
        $success = 'تم تحديث حالة الطلب بنجاح';
    } catch(PDOException $e) {
        $error = 'حدث خطأ: ' . $e->getMessage();
    }
}

// جلب الطلاب حسب الكلية
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

$sql = "SELECT s.*, f.name_ar as faculty_name FROM students s 
        JOIN faculties f ON s.faculty_id = f.id 
        WHERE s.faculty_id = ?";
$params = [$_SESSION['faculty_id']];

if ($filter != 'all') {
    $sql .= " AND s.processing_status = ?";
    $params[] = $filter;
}

if (!empty($search)) {
    $sql .= " AND (s.nom_ar LIKE ? OR s.prenom_ar LIKE ? OR s.email LIKE ? OR s.bac_number LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// إحصائيات
$stats_stmt = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN processing_status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN processing_status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN processing_status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN processing_status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM students WHERE faculty_id = ?");
$stats_stmt->execute([$_SESSION['faculty_id']]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة مسؤول الكلية</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <div class="nav-content">
                <h2>👨‍💼 لوحة مسؤول الكلية</h2>
                <div class="nav-links">
                    <span>مرحباً، <?php echo $_SESSION['username']; ?></span>
                    <a href="logout.php" class="btn btn-danger">تسجيل الخروج</a>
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
        
        <!-- الإحصائيات -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>إجمالي الطلبات</p>
                </div>
            </div>
            
            <div class="stat-card pending">
                <div class="stat-icon">⏳</div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>قيد الانتظار</p>
                </div>
            </div>
            
            <div class="stat-card processing">
                <div class="stat-icon">🔄</div>
                <div class="stat-info">
                    <h3><?php echo $stats['processing']; ?></h3>
                    <p>قيد المعالجة</p>
                </div>
            </div>
            
            <div class="stat-card approved">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['approved']; ?></h3>
                    <p>مقبول</p>
                </div>
            </div>
            
            <div class="stat-card rejected">
                <div class="stat-icon">❌</div>
                <div class="stat-info">
                    <h3><?php echo $stats['rejected']; ?></h3>
                    <p>مرفوض</p>
                </div>
            </div>
        </div>
        
        <!-- الفلترة والبحث -->
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>حالة الطلب:</label>
                    <select name="filter" class="form-control" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>الكل</option>
                        <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>قيد الانتظار</option>
                        <option value="processing" <?php echo $filter == 'processing' ? 'selected' : ''; ?>>قيد المعالجة</option>
                        <option value="approved" <?php echo $filter == 'approved' ? 'selected' : ''; ?>>مقبول</option>
                        <option value="rejected" <?php echo $filter == 'rejected' ? 'selected' : ''; ?>>مرفوض</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>البحث:</label>
                    <input type="text" name="search" class="form-control" placeholder="بحث بالاسم، البريد، أو رقم البكالوريا" value="<?php echo $search; ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">بحث</button>
                <?php if ($filter != 'all' || !empty($search)): ?>
                    <a href="admin_panel.php" class="btn btn-secondary">إعادة تعيين</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- جدول الطلاب -->
        <div class="table-container">
            <table class="students-table">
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
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($students) > 0): ?>
                        <?php foreach ($students as $index => $student): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo $student['prenom_ar'] . ' ' . $student['nom_ar']; ?></td>
                            <td><?php echo $student['email']; ?></td>
                            <td><?php echo $student['phone']; ?></td>
                            <td><?php echo $student['bac_year']; ?></td>
                            <td><?php echo $student['bac_number']; ?></td>
                            <td>
                                <?php
                                $systems = [
                                    'licence' => 'ليسانس',
                                    'master' => 'ماستر',
                                    'engineer' => 'مهندس',
                                    'doctorate' => 'دكتوراه'
                                ];
                                echo $systems[$student['study_system']];
                                ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $student['processing_status']; ?>">
                                    <?php
                                    $statuses = [
                                        'pending' => 'قيد الانتظار',
                                        'processing' => 'قيد المعالجة',
                                        'approved' => 'مقبول',
                                        'rejected' => 'مرفوض'
                                    ];
                                    echo $statuses[$student['processing_status']];
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d', strtotime($student['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewStudent(<?php echo $student['id']; ?>)">عرض</button>
                                <button class="btn btn-sm btn-primary" onclick="updateStatus(<?php echo $student['id']; ?>, '<?php echo $student['prenom_ar'] . ' ' . $student['nom_ar']; ?>', '<?php echo $student['email']; ?>')">تحديث</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center">لا توجد طلبات</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- نافذة تحديث الحالة -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>تحديث حالة الطلب</h2>
            <form method="POST" id="statusForm">
                <input type="hidden" name="student_id" id="student_id">
                <input type="hidden" name="update_status" value="1">
                
                <div class="form-group">
                    <label>اسم الطالب:</label>
                    <input type="text" id="student_name" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label>البريد الإلكتروني:</label>
                    <input type="text" id="student_email" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label>الحالة الجديدة:</label>
                    <select name="status" id="status" class="form-control" required onchange="toggleApprovalFields()">
                        <option value="pending">قيد الانتظار</option>
                        <option value="processing">قيد المعالجة</option>
                        <option value="approved">مقبول</option>
                        <option value="rejected">مرفوض</option>
                    </select>
                </div>
                
                <div id="approvalFields" style="display: none;">
                    <div class="form-group">
                        <label>اسم المستخدم (Compte):</label>
                        <input type="text" name="compte" id="compte" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>كلمة المرور:</label>
                        <input type="text" name="password" id="password" class="form-control">
                        <button type="button" class="btn btn-sm btn-secondary mt-1" onclick="generatePassword()">توليد كلمة مرور</button>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">حفظ</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="./assets/js/admin.js"></script>
</body>
</html>
