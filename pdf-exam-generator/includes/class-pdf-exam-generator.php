<?php

class Pdf_Exam_Generator {

    protected $loader;
    protected $plugin_name;
    protected $version;
    protected $exam_handler;

    public function __construct() {
        if ( defined( 'PDF_EXAM_GENERATOR_VERSION' ) ) {
            $this->version = PDF_EXAM_GENERATOR_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'pdf-exam-generator';

        $this->load_dependencies();
        $this->instantiate_handlers();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    private function instantiate_handlers() {
        $this->exam_handler = new Exam_Handler();
    }

    private function load_dependencies() {
        /**
         * The class responsible for processing PDFs.
         */
        require_once plugin_dir_path( __FILE__ ) . 'class-pdf-processor.php';

        /**
         * The class responsible for OpenAI integration.
         */
        require_once plugin_dir_path( __FILE__ ) . 'class-openai-integration.php';

        /**
         * The class responsible for handling exams.
         */
        require_once plugin_dir_path( __FILE__ ) . 'class-exam-handler.php';

        /**
         * The class responsible for MyCred integration.
         */
        require_once plugin_dir_path( __FILE__ ) . 'class-mycred-integration.php';

        /**
         * The class responsible for database interactions.
         */
        require_once plugin_dir_path( __FILE__ ) . 'class-database.php';
    }

    private function define_admin_hooks() {
        // Admin-specific hooks will be defined here.
    }

    private function define_public_hooks() {
        add_shortcode( 'pdf_exam_generator', array( $this->exam_handler, 'render_shortcode' ) );
    }

    public function run() {
        // The plugin execution starts here.
    }

}
