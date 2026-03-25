<?php
include('db_connect.php');
date_default_timezone_set('Asia/Manila');

// 🧩 Get student input (from form)
$student_input = isset($_POST['input_value']) ? trim($_POST['input_value']) : '';

if ($student_input === '') {
    header("Location: index.php?error=empty_id");
    exit;
}

// ✅ VALIDATE: Student must exist in database
$sql = "SELECT student_id, fullname, course, year FROM students WHERE student_id = ? OR LOWER(TRIM(fullname)) = LOWER(TRIM(?)) LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("ss", $student_input, $student_input);
$stmt->execute();
$result = $stmt->get_result();

// If student NOT found in database, reject and redirect
if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: index.php?error=invalid");
    exit;
}

// Student found — fetch their data
$student = $result->fetch_assoc();
$stmt->close();

$student_id = $student['student_id'];
$fullname = $student['fullname'];
$course = $student['course'] ?? '';
$year = $student['year'] ?? '';

// 🕒 Get current day and time
$current_day = date('l');          // Monday, Tuesday, etc.
$current_time = date('H:i:s');     // e.g. 16:25:45
$current_date = date('Y-m-d');     // e.g. 2025-10-31

// Determine status based on day and time
function determine_status($day, $time) {
    $time = trim($time ?? '');
    if ($time === '') return 'Absent';
    $t = date('H:i:s', strtotime($time));

    if (strcasecmp($day, 'Monday') === 0) {
        if ($t <= '07:30:00') return 'Present';
        if ($t > '07:30:00' && $t <= '08:00:00') return 'Late';
        return 'Absent';
    }

    if (strcasecmp($day, 'Friday') === 0) {
        if ($t >= '16:00:00' && $t <= '17:00:00') return 'Present';
        return 'Absent';
    }

    return 'Absent';
}

$status = determine_status($current_day, $current_time);

// 🚀 Redirect to photo capture with validated student data
header("Location: capture_photo.php?" . http_build_query([
    'input_value' => $student_input,
    'student_id' => $student_id,
    'fullname' => $fullname,
    'course' => $course,
    'year' => $year,
    'current_day' => $current_day,
    'current_time' => $current_time,
    'current_date' => $current_date,
    'status' => $status
]));
exit;
?>