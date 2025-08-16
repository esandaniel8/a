<?php

class Exam_Handler {

    /**
     * Renders the [pdf_exam_generator] shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string The shortcode output.
     */
    public function render_shortcode( $atts ) {
        // Handle exam submission first, as it's a distinct action.
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'pdf_exam_submit' ) {
            return $this->handle_exam_submission();
        }

        if ( ! is_user_logged_in() ) {
            return '<p>You must be logged in to use the exam generator.</p>';
        }

        $user_id = get_current_user_id();
        $db_handler = new Database_Handler();

        // Check for an active exam first.
        $active_exam = $db_handler->get_active_exam_for_user( $user_id );
        if ( $active_exam ) {
            $this->enqueue_exam_scripts( $active_exam );
            ob_start();
            $exam_data = $active_exam; // Pass the raw exam data to the template
            include_once plugin_dir_path( dirname( __FILE__ ) ) . 'templates/exam-interface.php';
            return ob_get_clean();
        }

        // If no active exam, handle the upload form logic.
        $message = '';
        if ( isset( $_POST['pdf_exam_upload_nonce_field'] ) && wp_verify_nonce( $_POST['pdf_exam_upload_nonce_field'], 'pdf_exam_upload_nonce_action' ) ) {
            $mycred_integration = new MyCred_Integration();
            $required_points = 10;

            if ( ! $mycred_integration->user_has_enough_points( $user_id, $required_points ) ) {
                $current_balance = function_exists('mycred_get_users_balance') ? mycred_get_users_balance( $user_id ) : 0;
                $message = '<div class="notice notice-error is-dismissible"><p>You need ' . absint( $required_points ) . ' points to generate an exam. Your current balance: ' . absint( $current_balance ) . ' points.</p></div>';
            } else {
                $this->handle_exam_generation_process( $user_id, $required_points, $mycred_integration, $message );
                // After processing, check again for an active exam to display it immediately.
                $active_exam = $db_handler->get_active_exam_for_user( $user_id );
                if ( $active_exam ) {
                    $this->enqueue_exam_scripts( $active_exam );
                    ob_start();
                    echo $message; // Show success message from generation
                    $exam_data = $active_exam;
                    include_once plugin_dir_path( dirname( __FILE__ ) ) . 'templates/exam-interface.php';
                    return ob_get_clean();
                }
            }
        }

        ob_start();
        echo $message;
        include_once plugin_dir_path( dirname( __FILE__ ) ) . 'templates/upload-form.php';
        return ob_get_clean();
    }

    /**
     * Handles the main logic for processing the PDF and generating the exam.
     *
     * @param int    $user_id            The user ID.
     * @param int    $required_points    The points required.
     * @param object $mycred_integration The MyCred_Integration instance.
     * @param string &$message           The message to be displayed to the user.
     */
    private function enqueue_exam_scripts( $active_exam ) {
        wp_enqueue_style(
            'pdf-exam-styles',
            plugin_dir_url( __DIR__ ) . 'assets/css/exam-styles.css',
            array(),
            '1.0.0'
        );
        wp_enqueue_script(
            'pdf-exam-interface',
            plugin_dir_url( __DIR__ ) . 'assets/js/exam-interface.js',
            array( 'jquery' ),
            '1.0.0',
            true
        );

        // Pass data to the script
        $questions = json_decode( $active_exam->questions_json );
        wp_localize_script( 'pdf-exam-interface', 'pdfExamData', array(
            'questions' => $questions,
            'examId'    => $active_exam->id,
            'nonce'     => wp_create_nonce( 'pdf_exam_submit_nonce' ),
        ) );
    }

    private function handle_exam_submission() {
        if ( ! is_user_logged_in() ) {
            return '<p>You must be logged in to submit an exam.</p>';
        }

        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'pdf_exam_submit_nonce' ) ) {
            return '<div class="notice notice-error"><p>Security check failed. Could not submit exam.</p></div>';
        }

        $exam_id = isset( $_POST['exam_id'] ) ? absint( $_POST['exam_id'] ) : 0;
        $answers = isset( $_POST['answers'] ) ? json_decode( stripslashes( $_POST['answers'] ), true ) : array();

        $scoring_result = $this->score_exam( $exam_id, $answers );

        if ( is_wp_error( $scoring_result ) ) {
            return '<div class="notice notice-error"><p>Error scoring exam: ' . esc_html( $scoring_result->get_error_message() ) . '</p></div>';
        }

        $db_handler = new Database_Handler();
        $attempt_data = array(
            'exam_id'         => $exam_id,
            'user_id'         => get_current_user_id(),
            'answers_json'    => wp_json_encode( $answers ),
            'score'           => $scoring_result['score'],
            'total_questions' => $scoring_result['total_questions'],
        );
        $attempt_id = $db_handler->save_exam_attempt( $attempt_data );

        if ( ! $attempt_id ) {
            return '<div class="notice notice-error"><p>There was an error saving your exam results. Please contact an administrator.</p></div>';
        }

        // Add performance feedback to results
        $scoring_result['feedback'] = $this->get_performance_feedback( $scoring_result['percentage'] );
        $scoring_result['attempt_id'] = $attempt_id;

        // Clear the session storage for this exam now that it's complete.
        // This is a server-side action, but we can pass a flag to JS to do it.
        // For now, we'll assume the user can clear it or it will expire.
        // A better approach would be an AJAX submission.

        // Render the results template
        ob_start();
        $results_data = $scoring_result;
        include_once plugin_dir_path( dirname( __FILE__ ) ) . 'templates/results-page.php';
        return ob_get_clean();
    }

    /**
     * Scores a completed exam.
     *
     * @param int   $exam_id           The ID of the exam.
     * @param array $submitted_answers The user's answers.
     * @return array|WP_Error An array with score details or a WP_Error on failure.
     */
    private function score_exam( $exam_id, $submitted_answers ) {
        $db_handler = new Database_Handler();
        $exam = $db_handler->get_exam_by_id( $exam_id );

        if ( ! $exam || $exam->user_id != get_current_user_id() ) {
            return new WP_Error( 'invalid_exam', 'Could not find a valid exam for the current user.' );
        }

        $questions = json_decode( $exam->questions_json, true );
        if ( ! is_array( $questions ) || empty($questions) ) {
            return new WP_Error( 'invalid_questions', 'The exam questions are corrupted or empty.' );
        }

        $score = 0;
        $total_questions = count( $questions );
        $results_breakdown = array();

        foreach ( $questions as $question ) {
            $question_id = $question['id'];
            $correct_answer = $question['correct_answer'];
            $user_answer = isset( $submitted_answers[ $question_id ] ) ? $submitted_answers[ $question_id ] : null;

            $is_correct = ( (string) $user_answer === (string) $correct_answer );
            if ( $is_correct ) {
                $score++;
            }

            $results_breakdown[] = array(
                'question'       => $question['question'],
                'options'        => $question['options'],
                'correct_answer' => $correct_answer,
                'user_answer'    => $user_answer,
                'is_correct'     => $is_correct,
                'explanation'    => $question['explanation'],
            );
        }

        if ( $total_questions === 0 ) {
            return new WP_Error( 'no_questions', 'The exam has no questions to score.' );
        }

        $percentage = round( ( $score / $total_questions ) * 100 );

        return array(
            'score'             => $score,
            'total_questions'   => $total_questions,
            'percentage'        => $percentage,
            'results_breakdown' => $results_breakdown,
        );
    }

    private function get_performance_feedback( $percentage ) {
        if ( $percentage >= 90 ) return "Excellent mastery!";
        if ( $percentage >= 80 ) return "Good understanding!";
        if ( $percentage >= 70 ) return "Fair grasp";
        if ( $percentage >= 60 ) return "Needs improvement";
        return "Study more - review the explanations";
    }

    private function handle_exam_generation_process( $user_id, $required_points, $mycred_integration, &$message ) {
        $pdf_processor = new PDF_Processor();
        $upload_result = $pdf_processor->handle_upload();

        if ( is_wp_error( $upload_result ) ) {
            $message = '<div class="notice notice-error is-dismissible"><p>' . $upload_result->get_error_message() . '</p></div>';
            return;
        }

        $extracted_text = $pdf_processor->extract_text_from_pdf( $upload_result['file'] );

        if ( is_wp_error( $extracted_text ) ) {
            $message = '<div class="notice notice-error is-dismissible"><p>' . $extracted_text->get_error_message() . '</p></div>';
            unlink( $upload_result['file'] );
            return;
        }

        $db_handler = new Database_Handler();
        $exam_id = $db_handler->create_pending_exam( $user_id, basename( $upload_result['url'] ) );

        if ( ! $exam_id ) {
            $message = '<div class="notice notice-error is-dismissible"><p>Could not create a new exam record in the database.</p></div>';
            unlink( $upload_result['file'] );
            return;
        }

        // Now that we have an exam_id, we can proceed with point deduction.
        $log_entry = 'Cost for generating exam from ' . basename( $upload_result['url'] );
        $deduction_result = $mycred_integration->deduct_points( $user_id, $required_points, $log_entry, $exam_id );

        if ( ! $deduction_result ) {
            $message = '<div class="notice notice-error is-dismissible"><p>Could not deduct points. Please check your balance and try again.</p></div>';
            unlink( $upload_result['file'] );
            // TODO: Delete the pending exam record.
            return;
        }

        $openai_integration = new OpenAI_Integration();
        $generated_data = $openai_integration->generate_questions( $extracted_text );
        unlink( $upload_result['file'] ); // Clean up file now that we have the text.

        if ( is_wp_error( $generated_data ) ) {
            $refund_log_entry = 'Refund for failed exam generation (Exam ID: ' . $exam_id . '). Reason: ' . $generated_data->get_error_message();
            $mycred_integration->refund_points( $user_id, $required_points, $refund_log_entry, $exam_id );
            $db_handler->update_exam_with_questions( $exam_id, '{}', 'failed' );
            $message = '<div class="notice notice-error is-dismissible"><p>Failed to generate exam questions: ' . $generated_data->get_error_message() . ' Your points have been refunded.</p></div>';
        } else {
            $questions_json = json_encode( $generated_data['questions'] );
            $db_handler->update_exam_with_questions( $exam_id, $questions_json, 'active' );
            $question_count = count( $generated_data['questions'] );
            $message = '<div class="notice notice-success is-dismissible"><p>Successfully generated ' . $question_count . ' questions! Your exam is ready.</p></div>';
            // TODO: Redirect to the exam interface.
        }
    }
}
