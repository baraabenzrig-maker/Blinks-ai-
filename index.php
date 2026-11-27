<?php
// إعدادات CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// قراءة بيانات المستخدم
$input = json_decode(file_get_contents('php://input'), true);
$question = $input['question'] ?? 'مرحباً';

// جلب المفتاح السري من بيئة Render
$api_key = getenv('CENT_AI_KEY');
if (!$api_key) {
    echo json_encode(["answer" => "API Key is missing in server settings."]);
    exit();
}

// إعداد الطلب
$data = [
    "model" => "gpt-6-luna",
    "messages" => [
        ["role" => "system", "content" => "أنت مساعد ذكي، دقيق، ومنطقي. أجب على الأسئلة بوضوح وبدون حشو أو مقدمات."],
        ["role" => "user", "content" => $question]
    ],
    "max_tokens" => 4096,
    "temperature" => 0.2,
    "top_p" => 0.5
];

$ch = curl_init("https://api.cent-ai.dev/v1/chat/completions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_TIMEOUT, 60); // مهلة 60 ثانية
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . $api_key,
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo json_encode(["answer" => "cURL Error: " . $err]);
} elseif ($http_code != 200) {
    echo json_encode(["answer" => "AI API Error. Code: " . $http_code]);
} else {
    $result = json_decode($response, true);
    $answer = $result['choices'][0]['message']['content'] ?? 'لم يتم استلام رد صالح من الذكاء الاصطناعي.';
    echo json_encode(["answer" => $answer]);
}
?>
