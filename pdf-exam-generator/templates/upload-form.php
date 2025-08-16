<?php
/**
 * The template for the PDF upload form.
 *
 * This template can be overridden by copying it to yourtheme/pdf-exam-generator/upload-form.php.
 *
 * @package    PDF_Exam_Generator
 * @subpackage PDF_Exam_Generator/templates
 */
?>

<div id="pdf-exam-generator-form-container">
    <form id="pdf-exam-upload-form" method="post" action="" enctype="multipart/form-data">

        <?php
        // Add a nonce field for security
        wp_nonce_field( 'pdf_exam_upload_nonce_action', 'pdf_exam_upload_nonce_field' );
        ?>

        <p>
            <label for="pdf_file">Select a PDF file to generate an exam (Max size: 10MB):</label>
        </p>
        <p>
            <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf" required>
        </p>

        <?php
        // Add a submit button
        submit_button( 'Generate Exam' );
        ?>

    </form>
</div>
