<?php
// Replace this with your actual Hugging Face Space URL
$api_url = "https://nimesh-lakshan-thilakarathna-1997-api.hf.space/predict";
$api_key = "TechAid_Secret_Key_2025";

// Sample data for one student (Alex Doe)
$payload = [
    'input_list' => [
        [
            'sid' => 101,
            'data' => [3,4,2,3,4,2,3,4,3,4,3,4,2,3,4,2,3,4,3,4,3,4,2,3,4,2,3,4,3,4,3,4,2,3,4,2,3,4,3,4] // 40 dummy scores
        ]
    ]
];

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'X-API-Key: ' . $api_key
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    echo 'Curl Error: ' . curl_error($ch);
} else {
    echo "HTTP Status Code: $http_code\n";
    echo "Response:\n";
    echo $response;
}

curl_close($ch);
?>