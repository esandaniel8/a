<?php
/**
 * Plugin Name:       PDF to Exam Generator
 * Plugin URI:        https://example.com/
 * Description:       A student learning tool that converts PDF handouts into interactive multiple-choice exams with automated scoring and feedback.
 * Version:           1.0.0
 * Author:            Jules
 * Author URI:        https://example.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pdf-exam-generator
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

// Include the PDF Parser library.
require_once plugin_dir_path( __FILE__ ) . 'lib/pdf-parser/alt_autoload.php-dist';

/**
 * Current plugin version.
 */
define( 'PDF_EXAM_GENERATOR_VERSION', '1.0.0' );

/**
 * The code that runs during plugin activation.
 */
function activate_pdf_exam_generator() {
    // Check for MyCred dependency
    if ( ! function_exists( 'mycred_subtract' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            __( 'PDF to Exam Generator requires the myCred plugin to be installed and activated.', 'pdf-exam-generator' ),
            __( 'Plugin Dependency Error', 'pdf-exam-generator' ),
            array( 'back_link' => true )
        );
    }

    require_once plugin_dir_path( __FILE__ ) . 'includes/class-database.php';
    Database_Handler::create_tables();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_pdf_exam_generator() {
    // placeholder for deactivation logic
}

register_activation_hook( __FILE__, 'activate_pdf_exam_generator' );
register_deactivation_hook( __FILE__, 'deactivate_pdf_exam_generator' );


/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-pdf-exam-generator.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_pdf_exam_generator() {

    $plugin = new Pdf_Exam_Generator();
    $plugin->run();

}
run_pdf_exam_generator();
