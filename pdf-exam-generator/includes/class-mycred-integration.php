<?php

class MyCred_Integration {

    /**
     * Check if a user has enough points.
     *
     * @param int $user_id The ID of the user to check.
     * @param int $required_points The number of points required.
     * @return bool True if the user has enough points, false otherwise.
     */
    public function user_has_enough_points( $user_id, $required_points ) {
        if ( ! function_exists( 'mycred_get_users_balance' ) ) {
            // MyCred is not active, or something is wrong.
            // The activation hook should prevent this, but as a safeguard:
            return false;
        }

        $balance = mycred_get_users_balance( $user_id );
        return $balance >= $required_points;
    }

    /**
     * Deduct points from a user's balance.
     *
     * @param int    $user_id The user ID.
     * @param float  $amount The amount of points to deduct.
     * @param string $log_entry The log entry for the transaction.
     * @param int    $exam_id The ID of the exam being generated.
     * @return bool|int False on failure, or the new log entry ID on success.
     */
    public function deduct_points( $user_id, $amount, $log_entry, $exam_id ) {
        if ( ! function_exists( 'mycred_subtract' ) ) {
            return false;
        }

        return mycred_subtract(
            'pdf_exam_cost',    // Reference
            $user_id,           // User ID
            $amount,            // Amount
            $log_entry,         // Log template
            $exam_id,           // Reference ID
            'pdf-exam-generator'// Data (can be plugin slug)
        );
    }

    /**
     * Refund points to a user's balance.
     *
     * @param int    $user_id The user ID.
     * @param float  $amount The amount of points to refund.
     * @param string $log_entry The log entry for the transaction.
     * @param int    $exam_id The ID of the exam that failed.
     * @return bool|int False on failure, or the new log entry ID on success.
     */
    public function refund_points( $user_id, $amount, $log_entry, $exam_id ) {
        if ( ! function_exists( 'mycred_add' ) ) {
            return false;
        }

        return mycred_add(
            'pdf_exam_refund',  // Reference
            $user_id,           // User ID
            $amount,            // Amount
            $log_entry,         // Log template
            $exam_id,           // Reference ID
            'pdf-exam-generator'// Data
        );
    }
}
