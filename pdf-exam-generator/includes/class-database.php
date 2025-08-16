<?php

class Database_Handler {

    /**
     * Create the necessary database tables.
     */
    public static function create_tables() {
        global $wpdb;

        $table_name_exams = $wpdb->prefix . 'pdf_exams';
        $table_name_attempts = $wpdb->prefix . 'exam_attempts';
        $charset_collate = $wpdb->get_charset_collate();

        $sql_exams = "CREATE TABLE $table_name_exams (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            pdf_filename varchar(255) NOT NULL,
            questions_json longtext NOT NULL,
            created_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            status varchar(20) DEFAULT 'active' NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        $sql_attempts = "CREATE TABLE $table_name_attempts (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            exam_id mediumint(9) NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            answers_json text NOT NULL,
            score int(11) NOT NULL,
            total_questions int(11) NOT NULL,
            points_cost int(11) DEFAULT 10 NOT NULL,
            mycred_deduction_log_id bigint(20) unsigned,
            completed_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            PRIMARY KEY  (id),
            KEY exam_id (exam_id)
        ) $charset_collate;";

        if ( ! function_exists( 'dbDelta' ) ) {
            require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        }
        dbDelta( $sql_exams );
        dbDelta( $sql_attempts );
    }

    /**
     * Creates a new exam record with a pending status.
     *
     * @param int    $user_id      The ID of the user.
     * @param string $pdf_filename The name of the uploaded PDF file.
     * @return int|false The new exam ID on success, false on failure.
     */
    public function create_pending_exam( $user_id, $pdf_filename ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pdf_exams';

        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id'        => $user_id,
                'pdf_filename'   => $pdf_filename,
                'questions_json' => '', // Initially empty
                'created_at'     => current_time( 'mysql' ),
                'status'         => 'pending',
            ),
            array(
                '%d', // user_id
                '%s', // pdf_filename
                '%s', // questions_json
                '%s', // created_at
                '%s', // status
            )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Updates an exam record with questions and a new status.
     *
     * @param int    $exam_id        The ID of the exam to update.
     * @param string $questions_json The JSON string of questions.
     * @param string $status         The new status for the exam.
     * @return bool True on success, false on failure.
     */
    public function update_exam_with_questions( $exam_id, $questions_json, $status ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pdf_exams';

        $result = $wpdb->update(
            $table_name,
            array(
                'questions_json' => $questions_json,
                'status'         => $status,
            ),
            array( 'id' => $exam_id ), // WHERE clause
            array(
                '%s', // questions_json
                '%s', // status
            ),
            array( '%d' ) // WHERE format
        );

        return $result !== false;
    }

    /**
     * Retrieves the most recent active exam for a user.
     *
     * @param int $user_id The user ID.
     * @return object|null The exam object on success, null if not found.
     */
    public function get_active_exam_for_user( $user_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pdf_exams';

        // We also need to make sure the exam has questions.
        $sql = $wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d AND status = 'active' AND questions_json != '' ORDER BY created_at DESC LIMIT 1",
            $user_id
        );

        $exam = $wpdb->get_row( $sql );

        return $exam;
    }

    /**
     * Retrieves a specific exam by its ID.
     *
     * @param int $exam_id The exam ID.
     * @return object|null The exam object on success, null if not found.
     */
    public function get_exam_by_id( $exam_id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'pdf_exams';
        $sql = $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $exam_id );
        return $wpdb->get_row( $sql );
    }

    /**
     * Saves a user's exam attempt to the database.
     *
     * @param array $attempt_data The data for the attempt.
     * @return int|false The new attempt ID on success, false on failure.
     */
    public function save_exam_attempt( $attempt_data ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'exam_attempts';

        $data = array(
            'exam_id'         => $attempt_data['exam_id'],
            'user_id'         => $attempt_data['user_id'],
            'answers_json'    => $attempt_data['answers_json'],
            'score'           => $attempt_data['score'],
            'total_questions' => $attempt_data['total_questions'],
            'completed_at'    => current_time( 'mysql' ),
        );

        $formats = array(
            '%d', // exam_id
            '%d', // user_id
            '%s', // answers_json
            '%d', // score
            '%d', // total_questions
            '%s', // completed_at
        );

        $result = $wpdb->insert( $table_name, $data, $formats );

        return $result ? $wpdb->insert_id : false;
    }
}
