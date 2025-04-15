<?php
// Shortcode registrieren
namespace Yehor\Leistungsverzeichnis\shortcode;

add_shortcode('modul_leistung', function ($atts) {
    $atts = shortcode_atts([
        'leistung'  => '',
        'aktionen'  => '',
        'enthalten' => ''
    ], $atts);

    ob_start(); ?>
    <div class="modul-box">
        <h3><?php echo esc_html($atts['leistung']); ?></h3>
        <p><strong>Aktionen:</strong> <?php echo esc_html($atts['aktionen']); ?></p>
        <p><strong>Leistung enthalten:</strong> <?php echo esc_html($atts['enthalten']); ?></p>
    </div>
    <?php return ob_get_clean();
});
