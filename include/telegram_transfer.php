<?php

Signal::connect('ticket.transfered', function($ticket) {

    $dept = $ticket->getDept();
    $deptName = $dept ? $dept->getName() : "";

    if ($deptName == "Desarrollo") {

        $botToken = "8765368265:AAGkh1mN0JYTGK4RFM6HZXnIb9QrAGe3AEw";
        $chatId = "-1003759894357";

        $ticketNumber = $ticket->getNumber();
        $subject = $ticket->getSubject();
        $ticketId = $ticket->getId();

        $message = "⚠️ TICKET ESCALADO A DESARROLLO\n\n";
        $message .= "Ticket: #$ticketNumber\n";
        $message .= "Asunto: $subject\n\n";
        $message .= "Abrir ticket:\n";
        $message .= "http://localhost/osticket/scp/tickets.php?id=".$ticketId;

        file_get_contents(
            "https://api.telegram.org/bot$botToken/sendMessage?chat_id=$chatId&text=" 
            . urlencode($message)
        );
    }

});