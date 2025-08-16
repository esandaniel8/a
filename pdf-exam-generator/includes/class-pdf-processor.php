<?php

class PDF_Processor {

    /**
     * Handles the PDF file upload.
     *
     * @return array|WP_Error Array of uploaded file data on success, WP_Error on failure.
     */
    public function handle_upload() {
        // Check user capabilities
        if ( ! current_user_can( 'upload_files' ) ) {
            return new WP_Error( 'capability_error', __( 'You do not have permission to upload files.', 'pdf-exam-generator' ) );
        }

        // Check if file is uploaded
        if ( ! isset( $_FILES['pdf_file'] ) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK ) {
            return new WP_Error( 'upload_error', __( 'File upload error. Please try again.', 'pdf-exam-generator' ) );
        }

        // Validate file size (max 10MB)
        $max_size = 10 * 1024 * 1024;
        if ( $_FILES['pdf_file']['size'] > $max_size ) {
            return new WP_Error( 'size_error', __( 'File is too large. Maximum size is 10MB.', 'pdf-exam-generator' ) );
        }

        // Validate file type (must be PDF)
        $file_info = wp_check_filetype_and_ext( $_FILES['pdf_file']['tmp_name'], $_FILES['pdf_file']['name'] );
        if ( empty( $file_info['ext'] ) || 'pdf' !== $file_info['ext'] ) {
             return new WP_Error( 'type_error', __( 'Invalid file type. Only PDF files are allowed.', 'pdf-exam-generator' ) );
        }

        // Use wp_upload_bits to move the file to the uploads directory.
        $upload = wp_upload_bits( $_FILES['pdf_file']['name'], null, file_get_contents( $_FILES['pdf_file']['tmp_name'] ) );

        if ( ! empty( $upload['error'] ) ) {
            return new WP_Error( 'upload_failed', __( 'Failed to upload file. Error: ', 'pdf-exam-generator' ) . $upload['error'] );
        }

        return $upload;
    }

    /**
     * Extracts text from a PDF file.
     *
     * @param string $filepath The path to the PDF file.
     * @return string|WP_Error The extracted text on success, WP_Error on failure.
     */
    public function extract_text_from_pdf( $filepath ) {
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile( $filepath );
            $text = $pdf->getText();
            return $text;
        } catch ( \Exception $e ) {
            // If the library throws an exception, catch it and return a WP_Error.
            return new WP_Error( 'pdf_parsing_error', 'Error processing PDF file: ' . $e->getMessage() );
        }
    }
}
