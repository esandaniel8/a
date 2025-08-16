<?php
/**
 * The settings page for the plugin.
 *
 * @package    PDF_Exam_Generator
 * @subpackage PDF_Exam_Generator/admin
 */

// Add logic for the settings page here.
?>
<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
    <form action="options.php" method="post">
        <?php
        // output security fields for the registered setting "pdf_exam_generator_options"
        settings_fields( 'pdf_exam_generator_options' );
        // output setting sections and their fields
        do_settings_sections( 'pdf_exam_generator' );
        // output save settings button
        submit_button( 'Save Settings' );
        ?>
    </form>
</div>
