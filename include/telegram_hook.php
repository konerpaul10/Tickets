<?php

function sendTelegramMessage($ticket) {

    $botToken = "8765368265:AAGkh1mN0JYTGK4RFM6HZXnIb9QrAGe3AEw";
    $chatId = "1533778698";

    $ticketNumber = $ticket->getNumber();
    $subject = $ticket->getSubject();

    $message = "🎫 Nuevo Ticket\n";
    $message .= "Número: #$ticketNumber\n";
    $message .= "Asunto: $subject";

    $url = "https://api.telegram.org/bot$botToken/sendMessage";

    $data = [
        'chat_id' => $chatId,
        'text' => $message
    ];

    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];

    $context = stream_context_create($options);
    file_get_contents($url, false, $context);
}