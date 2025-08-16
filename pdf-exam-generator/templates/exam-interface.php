<?php
/**
 * The template for displaying the exam interface.
 *
 * This template can be overridden by copying it to yourtheme/pdf-exam-generator/exam-interface.php.
 *
 * @package    PDF_Exam_Generator
 * @subpackage PDF_Exam_Generator/templates
 * @version    1.0.0
 */

// The $exam_data variable is made available by the shortcode handler.
?>
<div id="pdf-exam-container" class="pdf-exam-container" data-exam-id="<?php echo esc_attr( $exam_data->id ); ?>">

    <div id="pdf-exam-header">
        <h2>Exam: <?php echo esc_html( $exam_data->pdf_filename ); ?></h2>
        <div id="pdf-exam-progress-container">
            <p id="pdf-exam-progress-text">Question 1 of 40</p>
            <div id="pdf-exam-progress-bar-container">
                <div id="pdf-exam-progress-bar" style="width: 2.5%;"></div>
            </div>
        </div>
    </div>

    <div id="pdf-exam-body">
        <div id="pdf-exam-question-container">
            <p class="pdf-exam-question-text"></p>
        </div>
        <form id="pdf-exam-options-form">
            <div class="pdf-exam-options">
                <!-- Options will be dynamically populated by JavaScript -->
            </div>
        </form>
    </div>

    <div id="pdf-exam-footer">
        <button id="pdf-exam-prev-btn" class="button">&laquo; Previous</button>
        <button id="pdf-exam-next-btn" class="button">Next &raquo;</button>
        <button id="pdf-exam-submit-btn" class="button button-primary" style="display: none;">Submit Exam</button>
    </div>

</div>
