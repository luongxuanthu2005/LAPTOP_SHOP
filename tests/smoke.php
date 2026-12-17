<?php

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000/user', '/');
$failures = [];
$checks = 0;

function checkResponse(string $label, string $url, int $expectedStatus, string $needle = ''): void
{
    global $checks, $failures;
    $checks++;

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'ignore_errors' => true,
            'timeout' => 10,
            'header' => "Accept: text/html\r\n",
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
        $status = (int) $match[1];
    }

    if ($status !== $expectedStatus) {
        $failures[] = "$label: expected HTTP $expectedStatus, got $status";
        return;
    }
    if ($needle !== '' && !str_contains((string) $body, $needle)) {
        $failures[] = "$label: response did not contain \"$needle\"";
        return;
    }

    echo "PASS $label\n";
}

checkResponse('Trang chủ tải được', "$baseUrl/index.php", 200, 'Laptop dành cho bạn');
checkResponse('Tìm kiếm theo từ khóa', "$baseUrl/index.php?q=ASUS", 200, 'ASUS');
checkResponse('Lọc theo danh mục', "$baseUrl/index.php?loai=GAMIN", 200, 'Laptop gaming');
checkResponse('Trang chi tiết tải được', "$baseUrl/product.php?id=1", 200, 'Cấu hình chi tiết');
checkResponse('Sản phẩm không tồn tại', "$baseUrl/product.php?id=999999", 404, 'Không tìm thấy laptop');

echo "\n$checks kiểm tra, " . count($failures) . " lỗi.\n";
foreach ($failures as $failure) {
    fwrite(STDERR, "FAIL $failure\n");
}
exit($failures ? 1 : 0);
