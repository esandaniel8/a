<?php

class OpenAI_Integration {

    /**
     * Get the OpenAI API key from settings.
     *
     * @return string The API key.
     */
    private function get_api_key() {
        // This should be retrieved from an options page.
        $api_key = get_option( 'pdf_exam_generator_openai_api_key' );
        return ! empty( $api_key ) ? $api_key : 'DUMMY_API_KEY_NEEDS_REPLACING';
    }

    /**
     * Generate exam questions from text using OpenAI API.
     *
     * @param string $pdf_text The text extracted from the PDF.
     * @return array|WP_Error The array of questions on success, WP_Error on failure.
     */
    public function generate_questions( $pdf_text ) {
        $api_key = $this->get_api_key();
        if ( empty( $api_key ) || $api_key === 'DUMMY_API_KEY_NEEDS_REPLACING' ) {
            // This error will be caught by the handler, which will then prompt the user.
            return new WP_Error( 'api_key_missing', 'OpenAI API key is not configured. Please configure it in the plugin settings.' );
        }

        $prompt = "Based on the following educational content, generate exactly 40 multiple-choice questions in JSON format. Each question should have a clear question stem, 4 answer options (A, B, C, D), the correct answer indicated, and a brief explanation of why the answer is correct. Questions should test understanding, not just memorization.\n\nContent: " . $pdf_text;

        $api_url = 'https://api.openai.com/v1/chat/completions';
        $model = 'gpt-3.5-turbo'; // This could be made configurable

        $body = array(
            'model'    => $model,
            'messages' => array(
                array(
                    'role'    => 'user',
                    'content' => $prompt,
                ),
            ),
            'temperature' => 0.5,
            'response_format' => array( 'type' => 'json_object' ),
        );

        $args = array(
            'body'    => json_encode( $body ),
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ),
            'timeout' => 120, // Increased timeout for potentially long generation
        );

        $response = wp_remote_post( $api_url, $args );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'api_connection_error', 'Failed to connect to OpenAI API: ' . $response->get_error_message() );
        }

        $response_body = wp_remote_retrieve_body( $response );
        $response_data = json_decode( $response_body, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error( 'api_json_error', 'Invalid JSON response from OpenAI.' );
        }

        if ( isset( $response_data['error'] ) ) {
            return new WP_Error( 'api_response_error', 'OpenAI API Error: ' . $response_data['error']['message'] );
        }

        if ( ! isset( $response_data['choices'][0]['message']['content'] ) ) {
            return new WP_Error( 'api_content_error', 'Unexpected response format from OpenAI.' );
        }

        $questions_json = $response_data['choices'][0]['message']['content'];
        $questions_data = json_decode( $questions_json, true );

        if ( json_last_error() !== JSON_ERROR_NONE || ! isset( $questions_data['questions'] ) || ! is_array( $questions_data['questions'] ) ) {
            return new WP_Error( 'questions_format_error', 'The generated questions are not in the expected JSON format. Please try again.' );
        }

        return $questions_data;
    }
}
