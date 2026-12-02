<?php
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

function clean_header_value($val) {
    return trim(str_replace(["\r", "\n", "%0a", "%0d"], ' ', (string)$val));
}

$name = strip_tags(clean_header_value($data['name'] ?? ''));
$mobile = preg_replace('/\D+/', '', (string)($data['mobile'] ?? ''));
$email = strip_tags(clean_header_value($data['email'] ?? ''));
$configuration = strip_tags(clean_header_value($data['configuration'] ?? 'Not specified'));
$visitDate = strip_tags(clean_header_value($data['visitDate'] ?? ''));
$visitTime = strip_tags(clean_header_value($data['visitTime'] ?? ''));
$source = strip_tags(clean_header_value($data['source'] ?? 'website'));

if (strlen($name) < 2 || !preg_match('/^[6-9]\d{9}$/', substr($mobile, -10))) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid name or mobile number']);
    exit;
}

$mobile10 = substr($mobile, -10);
$to = 'bombaysites@gmail.com';
$subject = "New Techton Akhand Lead: {$name} ({$configuration})";

$lines = [
    "You have received a new lead from Techton Akhand website.",
    "",
    "Name: {$name}",
    "Mobile: +91 {$mobile10}",
    "Email: " . ($email !== '' ? $email : 'Not provided'),
    "Interested In: {$configuration}",
    "Preferred Visit Date: " . ($visitDate !== '' ? $visitDate : 'Not specified'),
    "Preferred Visit Time: " . ($visitTime !== '' ? $visitTime : 'Not specified'),
    "Source: {$source}",
    "Submission Time (IST): " . gmdate('d-M-Y H:i:s', time() + 19800),
];

$body = implode("\r\n", $lines);

$host = preg_replace('/[^a-zA-Z0-9.-]/', '', $_SERVER['HTTP_HOST'] ?? 'akhandelite.in');
$host = preg_replace('/^www\./i', '', $host);
$domain = $host !== '' ? $host : 'akhandelite.in';
$replyTo = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : "noreply@{$domain}";

$headers = "From: leads@{$domain}\r\n";
$headers .= "Reply-To: {$replyTo}\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$sent = @mail($to, $subject, $body, $headers);

if ($sent) {
    echo json_encode(['ok' => true, 'channel' => 'php']);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Mail function unavailable']);
}
