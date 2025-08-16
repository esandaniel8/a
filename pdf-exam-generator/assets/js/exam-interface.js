jQuery(document).ready(function($) {
    // Check if the exam container and data exist
    if ($('#pdf-exam-container').length === 0 || typeof pdfExamData === 'undefined') {
        return;
    }

    // --- STATE ---
    let currentQuestionIndex = 0;
    const questions = pdfExamData.questions;
    const totalQuestions = questions.length;
    const examId = pdfExamData.examId;
    let userAnswers = {}; // This will be our in-memory store

    // --- SELECTORS ---
    const questionTextEl = $('.pdf-exam-question-text');
    const optionsContainerEl = $('.pdf-exam-options');
    const prevBtn = $('#pdf-exam-prev-btn');
    const nextBtn = $('#pdf-exam-next-btn');
    const submitBtn = $('#pdf-exam-submit-btn');
    const progressTextEl = $('#pdf-exam-progress-text');
    const progressBarEl = $('#pdf-exam-progress-bar');

    // --- FUNCTIONS ---

    // Function to load answers from sessionStorage
    function loadAnswers() {
        const storedAnswers = sessionStorage.getItem('pdf_exam_answers_' + examId);
        if (storedAnswers) {
            userAnswers = JSON.parse(storedAnswers);
        }
    }

    // Function to save an answer to sessionStorage
    function saveAnswer(questionId, answer) {
        userAnswers[questionId] = answer;
        sessionStorage.setItem('pdf_exam_answers_' + examId, JSON.stringify(userAnswers));
    }

    // Function to render a question
    function renderQuestion(index) {
        const question = questions[index];
        questionTextEl.html(question.question); // Use .html() to render potential formatting

        let optionsHtml = '';
        // Ensure options is an object before iterating
        if (question.options && typeof question.options === 'object') {
            for (const key in question.options) {
                const optionId = `q${question.id}_option_${key}`;
                const checked = (userAnswers[question.id] === key) ? 'checked' : '';
                optionsHtml += `
                    <div class="pdf-exam-option">
                        <input type="radio" id="${optionId}" name="question_${question.id}" value="${key}" ${checked}>
                        <label for="${optionId}">${key}. ${question.options[key]}</label>
                    </div>
                `;
            }
        }
        optionsContainerEl.html(optionsHtml);
        updateProgress();
        updateNavButtons();
    }

    // Function to update progress indicators
    function updateProgress() {
        progressTextEl.text(`Question ${currentQuestionIndex + 1} of ${totalQuestions}`);
        const progressPercent = ((currentQuestionIndex + 1) / totalQuestions) * 100;
        progressBarEl.css('width', progressPercent + '%');
    }

    // Function to update nav buttons and submit button visibility
    function updateNavButtons() {
        prevBtn.prop('disabled', currentQuestionIndex === 0);
        nextBtn.prop('disabled', currentQuestionIndex === totalQuestions - 1);

        if (currentQuestionIndex === totalQuestions - 1) {
            nextBtn.hide();
            // Check if all questions have been answered
            if (Object.keys(userAnswers).length === totalQuestions) {
                submitBtn.show();
            } else {
                submitBtn.hide();
            }
        } else {
            nextBtn.show();
            submitBtn.hide();
        }
    }

    // --- EVENT LISTENERS ---

    nextBtn.on('click', function() {
        if (currentQuestionIndex < totalQuestions - 1) {
            currentQuestionIndex++;
            renderQuestion(currentQuestionIndex);
        }
    });

    prevBtn.on('click', function() {
        if (currentQuestionIndex > 0) {
            currentQuestionIndex--;
            renderQuestion(currentQuestionIndex);
        }
    });

    optionsContainerEl.on('change', 'input[type="radio"]', function() {
        const questionId = questions[currentQuestionIndex].id;
        const selectedAnswer = $(this).val();
        saveAnswer(questionId, selectedAnswer);

        // After saving, check if we should show the submit button
        if (currentQuestionIndex === totalQuestions - 1) {
            if (Object.keys(userAnswers).length === totalQuestions) {
                submitBtn.show();
            }
        }
    });

    submitBtn.on('click', function(e) {
        e.preventDefault();

        if (Object.keys(userAnswers).length !== totalQuestions) {
            alert('Please answer all questions before submitting.');
            return;
        }

        $(this).prop('disabled', true).text('Submitting...');

        // Create a new form to submit the data
        const form = $('<form>', {
            method: 'POST',
            action: window.location.href // Submit to the same page
        });

        // Add data as hidden inputs
        $('<input>').attr({ type: 'hidden', name: 'action', value: 'pdf_exam_submit' }).appendTo(form);
        $('<input>').attr({ type: 'hidden', name: 'exam_id', value: examId }).appendTo(form);
        $('<input>').attr({ type: 'hidden', name: 'nonce', value: pdfExamData.nonce }).appendTo(form);
        $('<input>').attr({ type: 'hidden', name: 'answers', value: JSON.stringify(userAnswers) }).appendTo(form);

        // Append the form to the body and submit it
        form.appendTo('body').submit();
    });

    // --- INITIALIZATION ---
    function init() {
        loadAnswers();
        renderQuestion(currentQuestionIndex);
    }

    init();
});
