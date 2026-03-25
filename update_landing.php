<?php
/**
 * Script para actualizar la página de landing
 * Ejecutar: http://localhost/update_landing.php
 */

require_once('bootstrap.php');
Bootstrap::loadConfig();
Bootstrap::defineTables(TABLE_PREFIX);

$html = '
<h1 style="font-family: \'Poppins\', sans-serif; font-weight: 700; font-size: 32px; color: #1a233a; margin-bottom: 20px; text-align: center;">
  CENTRO DE SOPORTE SENECA
</h1>

<h2 style="font-family: \'Poppins\', sans-serif; font-weight: 600; font-size: 22px; color: #2c3e5a; margin-bottom: 20px; text-align: center;">
  Bienvenido a tu espacio de asistencia técnica
</h2>

<div style="font-family: \'Inter\', sans-serif; font-size: 16px; line-height: 1.8; color: #333; max-width: 800px; margin: 0 auto;">
  <p style="text-align: center; margin-bottom: 20px;">
    En SENECA nos comprometemos a brindarte un servicio ágil,
    eficiente y de calidad. Para lograrlo, utilizamos un
    sistema de tickets que nos permite:
  </p>
  
  <ul style="list-style: none; padding: 0;">
    <li style="padding: 10px 0; border-bottom: 1px solid #eee;">✅ Asignar un número único a cada solicitud</li>
    <li style="padding: 10px 0; border-bottom: 1px solid #eee;">✅ Dar seguimiento en tiempo real a tu caso</li>
    <li style="padding: 10px 0; border-bottom: 1px solid #eee;">✅ Mantener un historial completo de tus consultas</li>
    <li style="padding: 10px 0;">✅ Garantizar que ninguna petición quede sin respuesta</li>
  </ul>
</div>
';

// Actualizar la landing page
$sql = "UPDATE ".PAGE_TABLE." SET body = '".db_input($html)."' WHERE type = 'landing' LIMIT 1";

if (db_query($sql)) {
    echo '<div style="background: #d4edda; padding: 20px; margin: 20px; border: 1px solid #28a745; border-radius: 5px;">';
    echo '<h2 style="color: #28a745;">✓ ¡Página de Landing Actualizada!</h2>';
    echo '<p>El texto ahora usa las fuentes Poppins e Inter.</p>';
    echo '<a href="index.php" style="background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;">Ver Página de Inicio</a>';
    echo '</div>';
} else {
    echo '<div style="background: #f8d7da; padding: 20px; margin: 20px; border: 1px solid #dc3545; border-radius: 5px;">';
    echo '<h2 style="color: #dc3545;">✗ Error al actualizar</h2>';
    echo '<p>' . db_error() . '</p>';
    echo '</div>';
}
?>
