<?php
require_once(_DIR_.'/telegram_notify.php');

sendTelegramMessage('123', 'Prueba Telegram', 'http://localhost/osticket/scp/tickets.php');

echo "Mensaje enviado (si todo está correcto, revisa Telegram)";