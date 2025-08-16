<?php
/**
 * The template for displaying the exam results.
 *
 * This template can be overridden by copying it to yourtheme/pdf-exam-generator/results-page.php.
 *
 * @package    PDF_Exam_Generator
 * @subpackage PDF_Exam_Generator/templates
 * @version    1.0.0
 */

// The $results_data variable is made available by the shortcode handler.
?>
<div class="pdf-exam-results-container">

    <div class="pdf-exam-results-summary">
        <h2>Your Exam Results</h2>
        <h3>
            Overall Score:
            <?php echo esc_html( $results_data['score'] ); ?> /
            <?php echo esc_html( $results_data['total_questions'] ); ?>
            (<?php echo esc_html( $results_data['percentage'] ); ?>%)
        </h3>
        <p class="pdf-exam-performance-feedback">
            <strong><?php echo esc_html( $results_data['feedback'] ); ?></strong>
        </p>
        <p class="pdf-exam-points-spent">
            📚 You spent 10 points for this exam.
        </p>
    </div>

    <div class="pdf-exam-incorrect-answers">
        <h3>Review Your Incorrect Answers</h3>
        <?php
        $incorrect_found = false;
        foreach ( $results_data['results_breakdown'] as $result ) {
            if ( ! $result['is_correct'] ) {
                $incorrect_found = true;
                ?>
                <div class="pdf-exam-incorrect-question">
                    <p class="question-text"><strong>Question:</strong> <?php echo esc_html( $result['question'] ); ?></p>
                    <p class="user-answer"><strong>Your answer:</strong> <span class="incorrect-answer-text"><?php echo esc_html( $result['options'][ $result['user_answer'] ] ?? 'Not answered' ); ?></span></p>
                    <p class="correct-answer"><strong>Correct answer:</strong> <span class="correct-answer-text"><?php echo esc_html( $result['options'][ $result['correct_answer'] ] ); ?></span></p>
                    <p class="explanation"><strong>Explanation:</strong> <?php echo esc_html( $result['explanation'] ); ?></p>
                </div>
                <?php
            }
        }
        if ( ! $incorrect_found ) {
            echo "<p>Congratulations! You answered all questions correctly.</p>";
        }
        ?>
    </div>

    <div class="pdf-exam-results-footer">
        <a href="<?php echo esc_url( get_permalink() ); ?>" class="button">Take Another Exam</a>
    </div>

</div>
