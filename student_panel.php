<?php
require_once './config/config.php';
check_login('student');

// جلب معلومات الطالب
$stmt = $conn->prepare("SELECT s.*, f.name_ar as faculty_name FROM students s JOIN faculties f ON s.faculty_id = f.id WHERE s.id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الطالب</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <div class="nav-content">
                <h2>🎓 لوحة الطالب</h2>
                <div class="nav-links">
                    <span>مرحباً، <?php echo $student['prenom_ar'] . ' ' . $student['nom_ar']; ?></span>
                    <a href="logout.php" class="btn btn-danger">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="student-panel">
            <div class="confirmation-banner">
                <div class="confirmation-icon">✅</div>
                <h2>تم تأكيد التسجيل في منصة طلب فتح حساب بريدي</h2>
            </div>
            
            <div class="info-cards">
                <div class="info-card">
                    <div class="card-header">
                        <h3>📧 معلومات الحساب</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="label">البريد الإلكتروني:</span>
                            <span class="value"><?php echo $student['email']; ?></span>
                        </div>
                        <?php if ($student['compte']): ?>
                        <div class="info-row">
                            <span class="label">اسم المستخدم:</span>
                            <span class="value"><?php echo $student['compte']; ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <span class="label">رقم الهاتف:</span>
                            <span class="value"><?php echo $student['phone']; ?></span>
							 </div>
							   <div class="info-row">
							 <span class="label"> 🔑 كلمة المرور : </span> <br>
                            <span class="value"><?php //echo ( $student['password']);?></span> 
							<span class="value"><?php echo htmlspecialchars($student['password']); ?></span>
														
                        </div>
                    </div>
                </div>
                
				  	
						
				
                <div class="info-card">
                    <div class="card-header">
                        <h3>👤 المعلومات الشخصية</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="label">الاسم بالعربية:</span>
                            <span class="value"><?php echo $student['prenom_ar'] . ' ' . $student['nom_ar']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">الاسم بالفرنسية:</span>
                            <span class="value"><?php echo $student['prenom_fr'] . ' ' . $student['nom_fr']; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="card-header">
                        <h3>🎓 المعلومات الأكاديمية</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-row">
                            <span class="label">الكلية:</span>
                            <span class="value"><?php echo $student['faculty_name']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">نظام الدراسة:</span>
                            <span class="value">
                                <?php
                                $systems = [
                                    'licence' => 'ليسانس',
                                    'master' => 'ماستر',
                                    'engineer' => 'مهندس',
                                    'doctorate' => 'دكتوراه'
                                ];
                                echo $systems[$student['study_system']];
                                ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="label">السنة الدراسية:</span>
                            <span class="value">
                                <?php
                                $years = [
                                    'first' => 'أولى',
                                    'second' => 'ثانية',
                                    'third' => 'ثالثة',
                                    'fourth' => 'رابعة',
                                    'fifth' => 'خامسة'
                                ];
                                echo $years[$student['study_year']];
                                ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="label">سنة البكالوريا:</span>
                            <span class="value"><?php echo $student['bac_year']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">رقم تسجيل البكالوريا:</span>
                            <span class="value"><?php echo $student['bac_number']; ?></span>
                        </div>
                        <?php if ($student['student_number']): ?>
                        <div class="info-row">
                            <span class="label">رقم تسجيل الطالب:</span>
                            <span class="value"><?php echo $student['student_number']; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="card-header">
                        <h3>📊 حالة الطلب</h3>
                    </div>
                    <div class="card-body">
                        <div class="status-badge status-<?php echo $student['processing_status']; ?>">
                            <?php
                            $statuses = [
                                'pending' => '⏳ قيد الانتظار',
                                'processing' => '🔄 قيد المعالجة',
                                'approved' => '✅ مقبول',
                                'rejected' => '❌ مرفوض'
                            ];
                            echo $statuses[$student['processing_status']];
                            ?>
                        </div>
                        
                        <?php if ($student['processing_status'] == 'approved'): ?>
                        <div class="alert alert-success mt-3">
                            <strong>تم قبول طلبك!</strong><br>
                            تم إرسال تفاصيل الحساب إلى بريدك الإلكتروني: <?php echo $student['email']; ?>
                        </div>
                        <?php elseif ($student['processing_status'] == 'processing'): ?>
                        <div class="alert alert-info mt-3">
                            طلبك قيد المعالجة. سيتم إشعارك قريباً.
                        </div>
                        <?php elseif ($student['processing_status'] == 'rejected'): ?>
                        <div class="alert alert-danger mt-3">
                            عذراً، تم رفض طلبك. يرجى التواصل مع إدارة الكلية.
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning mt-3">
                            طلبك قيد الانتظار. سيتم مراجعته قريباً.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
