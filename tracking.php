<?php
/**
 * MDJSENDER Tracking System
 * Save this as tracking.php on your web server
 */

// إعداد قاعدة البيانات
$servername = "localhost";
$username = "your_db_username";
$password = "your_db_password";
$dbname = "mdjsender_tracking";

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// الحصول على بيانات التتبع من URL
$type = $_GET['type'] ?? ''; // open or click
$tracking_id = $_GET['id'] ?? '';
$campaign_id = $_GET['campaign'] ?? 0;
$recipient_email = $_GET['email'] ?? '';
$url = $_GET['url'] ?? ''; // للروابط

// الحصول على معلومات الزائر
$ip_address = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];
$referrer = $_SERVER['HTTP_REFERER'] ?? '';
$timestamp = date('Y-m-d H:i:s');

// تحديد الموقع الجغرافي (بسيط)
function get_location_from_ip($ip) {
    // هذه وظيفة بسيطة، يمكنك استخدام API مثل ipinfo.io
    if ($ip == '127.0.0.1') {
        return 'Localhost';
    }
    
    // يمكنك إضافة API حقيقي هنا
    return 'Unknown';
}

$location = get_location_from_ip($ip_address);

if ($type == 'open') {
    // تتبع فتح البريد
    
    // حفظ في قاعدة البيانات
    $sql = "INSERT INTO tracking_events (tracking_id, campaign_id, recipient_email, 
            event_type, ip_address, user_agent, location, timestamp)
            VALUES (?, ?, ?, 'open', ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siss", $tracking_id, $campaign_id, $recipient_email, 
                     $ip_address, $user_agent, $location, $timestamp);
    
    if ($stmt->execute()) {
        // تحديث عدد الفتحات في الحملة
        $update_sql = "UPDATE campaigns SET open_count = open_count + 1 WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $campaign_id);
        $update_stmt->execute();
        
        // إرجاع بكسيل شفاف 1x1
        header('Content-Type: image/gif');
        echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        exit;
    }
    
} elseif ($type == 'click') {
    // تتبع النقر على الروابط
    
    // فك تشفير URL إذا كان مشفراً
    if (!empty($url) && base64_decode($url, true) !== false) {
        $url = base64_decode($url);
    }
    
    // التحقق من أن URL يبدأ بـ http:// أو https://
    if (!preg_match('/^https?:\/\//', $url)) {
        $url = 'http://' . $url;
    }
    
    // حفظ في قاعدة البيانات
    $sql = "INSERT INTO tracking_events (tracking_id, campaign_id, recipient_email, 
            event_type, ip_address, user_agent, location, clicked_url, timestamp)
            VALUES (?, ?, ?, 'click', ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sissss", $tracking_id, $campaign_id, $recipient_email, 
                     $ip_address, $user_agent, $location, $url, $timestamp);
    
    if ($stmt->execute()) {
        // تحديث عدد النقرات في الحملة
        $update_sql = "UPDATE campaigns SET click_count = click_count + 1 WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $campaign_id);
        $update_stmt->execute();
        
        // إعادة التوجيه إلى URL الأصلي
        header("Location: " . $url);
        exit;
    }
}

// إذا لم يكن هناك نوع تتبع معروف، عرض رسالة
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MDJSENDER Tracking System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        p {
            color: #666;
            line-height: 1.6;
        }
        .success {
            color: #10b981;
            font-size: 48px;
            margin-bottom: 20px;
        }
        .info {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: left;
        }
        .info-item {
            margin: 5px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success">✓</div>
        <h1>Tracking Successful</h1>
        <p>Your email activity has been tracked successfully.</p>
        
        <div class="info">
            <div class="info-item"><strong>Event:</strong> <?php echo htmlspecialchars($type); ?></div>
            <div class="info-item"><strong>Time:</strong> <?php echo $timestamp; ?></div>
            <div class="info-item"><strong>IP:</strong> <?php echo htmlspecialchars($ip_address); ?></div>
            <?php if($type == 'click' && !empty($url)): ?>
            <div class="info-item"><strong>Redirecting to:</strong> <?php echo htmlspecialchars($url); ?></div>
            <script>
                // إعادة التوجيه بعد 3 ثواني
                setTimeout(function() {
                    window.location.href = "<?php echo htmlspecialchars($url); ?>";
                }, 3000);
            </script>
            <?php endif; ?>
        </div>
        
        <p>This page will close automatically in a few seconds.</p>
    </div>
</body>
</html>

<?php
$conn->close();
?>