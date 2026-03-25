<?php
require_once INCLUDE_DIR.'class.plugin.php';

class TelegramNotifyPlugin extends Plugin {
    var $config_class = false; // No configuraciones por ahora
    var $plugin_name = "Telegram Notify";
    var $plugin_version = "1.0";
    var $plugin_author = "helpsenec_bot";

    function bootstrap() {
        // Hook para tickets nuevos
        Signal::connect('ticket.created', array($this, 'onTicketCreated'));
    }

    function onTicketCreated($ticket) {
        require_once 'telegram_notify_func.php';
        $ticketNumber = $ticket->getNumber();
        $ticketSubject = $ticket->getSubject();
        $ticketUrl = $ticket->getURL();
        sendTelegramMessage($ticketNumber, $ticketSubject, $ticketUrl);
    }
}