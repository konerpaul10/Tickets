<?php

$botToken = "8765368265:AAGkh1mN0JYTGK4RFM6HZXnIb9QrAGe3AEw";
$chatId = "1533778698";

$message = "Prueba desde osTicket para verificar si se envia el mensaje a telegram antes de tratar de incluir a la carpeta";

$url = "https://api.telegram.org/bot$botToken/sendMessage";

$data = [
    'chat_id' => $chatId,
    'text' => $message
];

$options = [
    'http' => [
        'header'  => "Content-type: application/x-www-form-urlencoded",
        'method'  => 'POST',
        'content' => http_build_query($data),
    ]
];

$context  = stream_context_create($options);
file_get_contents($url, false, $context);

echo "Mensaje enviado";