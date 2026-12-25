<?php
// quiz.php - Handles the main quiz flow: budget allocation and questions.

require_once 'auth_check.php';
require_once 'config.php';
require_once 'db.php';

$user_id = $_SESSION['user_id'];

// --- Game State Check ---
// 1. Find the current active quiz.
$quiz_result = $conn->query("SELECT id, title FROM thread_quizzes WHERE status = 'Active' AND NOW() BETWEEN start_date AND end_date LIMIT 1");
if ($quiz_result->num_rows === 0) {
    $_SESSION['message'] = "There is no active quiz right now. Please check back later.";
    $_SESSION['message_type'] = 'info';
    header('Location: dashboard.php');
    exit();
}
$active_quiz = $quiz_result->fetch_assoc();
$quiz_id = $active_quiz['id'];

// 2. Check if user has already completed the quiz.
$stmt = $conn->prepare("SELECT id FROM thread_scores WHERE user_id = ? AND quiz_id = ?");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $_SESSION['message'] = "You have already completed this week's quiz.";
    $_SESSION['message_type'] = 'info';
    header('Location: dashboard.php');
    exit();
}
$stmt->close();

// 3. Check if user has already allocated a budget.
$stmt = $conn->prepare("SELECT allocations FROM thread_user_budgets WHERE user_id = ? AND quiz_id = ?");
$stmt->bind_param("ii", $user_id, $quiz_id);
$stmt->execute();
$budget_result = $stmt->get_result();
$has_allocated_budget = $budget_result->num_rows > 0;
$stmt->close();

// --- Routing ---
if ($has_allocated_budget) {

    $step = (int)($_GET['step'] ?? 1);

    // On the first question of a new session, fetch all questions and store them.
    if ($step === 1 && !isset($_SESSION['quiz_questions'])) {
        $question_sql = "
            SELECT q.id, q.quiz_id, q.category_id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, c.name as category_name
            FROM thread_questions q
            JOIN thread_categories c ON q.category_id = c.id
            WHERE q.quiz_id = ?
            ORDER BY c.id, q.id
            LIMIT 10
        ";
        $stmt = $conn->prepare($question_sql);
        $stmt->bind_param("i", $quiz_id);
        $stmt->execute();
        $_SESSION['quiz_questions'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Also store the user's budget allocation in the session
        $budget_result = $conn->query("SELECT allocations FROM thread_user_budgets WHERE user_id = {$user_id} AND quiz_id = {$quiz_id}");
        $_SESSION['quiz_budget_allocations'] = json_decode($budget_result->fetch_assoc()['allocations'], true);
        
        // And initialize the toolkit usage
        $_SESSION['quiz_toolkit_used'] = ['ab_test' => false, 'strong_insight' => false, 'big_idea' => false];
    }

    // Check if the quiz is over.
    if ($step > 10) {
        header("Location: summary.php?quiz_id = " . $quiz_id);
        exit();
    }
    
    $question_index = $step - 1;
    if (!isset($_SESSION['quiz_questions'][$question_index])) {
        // This can happen if the user manually changes the step in the URL
        // Or if the quiz has fewer than 10 questions.
        header("Location: summary.php?quiz_id = " . $quiz_id);
        exit();
    }

    $current_question = $_SESSION['quiz_questions'][$question_index];
    $current_question['step'] = $step;
    $category_id = $current_question['category_id'];
    $investment = $_SESSION['quiz_budget_allocations'][$category_id] ?? 0;

    // --- SHOW QUESTION VIEW (This is now the only view rendered by PHP) ---
    include '_header.php';
    ?>
    <style>
        @keyframes flash-green { 
            50% { background-color: #10B981; color: white; border-color: #10B981; }
            100% { background-color: #10B981; color: white; border-color: #10B981; }
        }
        @keyframes flash-red { 
            50% { background-color: #EF4444; color: white; border-color: #EF4444; }
            100% { background-color: #EF4444; color: white; border-color: #EF4444; }
        }
        .flash-green { animation: flash-green 1s ease-in-out forwards; }
        .flash-red { animation: flash-red 1s ease-in-out forwards; }
        .correct-answer-highlight { background-color: #D1FAE5; border-color: #10B981; }
    </style>
    <main id="quiz-container" class="bg-white p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
        <div class="text-center mb-6">
            <p class="text-sm font-semibold text-indigo-600"><?php echo htmlspecialchars($current_question['category_name']); ?></p>
            <h2 class="text-2xl font-bold">Question <?php echo $step; ?> of 10</h2>
            <p class="mt-4 text-lg"><?php echo nl2br(htmlspecialchars($current_question['question_text'])); ?></p>
        </div>

        <div class="text-center bg-gray-100 p-4 rounded-lg mb-6">
            <p class="text-md">Your Investment for this Category:</p>
            <p class="text-3xl font-bold text-green-600">$<?php echo number_format($investment); ?></p>
        </div>

        <form id="question-form" action="process_answer.php" method="POST">
            <input type="hidden" name="question_id" value="<?php echo $current_question['id']; ?>">
            <input type="hidden" name="step" value="<?php echo $step; ?>">
            <input type="hidden" name="is_ajax" value="1">
            <input type="hidden" name="chosen_answer" id="chosen_answer_input" value="">
            <input type="hidden" name="multiplier" id="multiplier_input" value="">

            <h3 class="text-lg font-semibold text-center mb-2">1. Choose your answer</h3>
            <div id="answer-options" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                <button type="button" data-answer="A" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="font-bold">A)</span> <?php echo htmlspecialchars($current_question['option_a']); ?>
                </button>
                <button type="button" data-answer="B" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="font-bold">B)</span> <?php echo htmlspecialchars($current_question['option_b']); ?>
                </button>
                <button type="button" data-answer="C" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="font-bold">C)</span> <?php echo htmlspecialchars($current_question['option_c']); ?>
                </button>
                <button type="button" data-answer="D" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="font-bold">D)</span> <?php echo htmlspecialchars($current_question['option_d']); ?>
                </button>
            </div>

            <div class="p-4 rounded-lg bg-gray-800 text-white">
                <h3 class="text-lg font-semibold text-center mb-3">2. Confirm & Submit your answer</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <button type="button" data-multiplier="1.0" data-tool-name="Submit Answer" class="submit-btn bg-blue-500 hover:bg-blue-600 p-3 rounded-lg flex flex-col items-center justify-center">
                        <span class="font-bold text-lg">Submit Answer</span>
                        <span class="text-sm">(1x Multiplier)</span>
                    </button>
                    <button type="button" data-multiplier="0.5" data-tool-name="The A/B Test" <?php echo ($_SESSION['quiz_toolkit_used']['ab_test']) ? 'disabled' : ''; ?> class="submit-btn bg-yellow-500 hover:bg-yellow-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                        <span class="font-bold text-lg">Use A/B Test</span>
                        <span class="text-sm">(0.5x Multiplier)</span>
                    </button>
                    <button type="button" data-multiplier="2.0" data-tool-name="Strong Insight" <?php echo ($_SESSION['quiz_toolkit_used']['strong_insight']) ? 'disabled' : ''; ?> class="submit-btn bg-purple-500 hover:bg-purple-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                        <span class="font-bold text-lg">Use Strong Insight</span>
                        <span class="text-sm">(2x Multiplier)</span>
                    </button>
                    <button type="button" data-multiplier="3.0" data-tool-name="The Big Idea" <?php echo ($_SESSION['quiz_toolkit_used']['big_idea']) ? 'disabled' : ''; ?> class="submit-btn bg-red-500 hover:bg-red-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                        <span class="font-bold text-lg">Use The Big Idea</span>
                        <span class="text-sm">(3x Multiplier)</span>
                    </button>
                </div>
            </div>
        </form>
    </main>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">Confirm Action</h3>
                <div class="mt-2 px-7 py-3"><p class="text-sm text-gray-500" id="modal-body">Are you sure?</p></div>
                <div class="items-center px-4 py-3">
                    <button id="modal-cancel-btn" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300 mr-2">Cancel</button>
                    <button id="modal-confirm-btn" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const quizContainer = document.getElementById('quiz-container');
        
        // Modal elements
        const modal = document.getElementById('confirmation-modal');
        const modalTitle = document.getElementById('modal-title');
        const modalBody = document.getElementById('modal-body');
        const modalCancelBtn = document.getElementById('modal-cancel-btn');
        const modalConfirmBtn = document.getElementById('modal-confirm-btn');

        // State variables
        let currentInvestment = <?php echo $investment; ?>;
        let currentQuestionData = <?php echo json_encode($current_question); ?>;
        let selectedAnswer = '';
        let selectedMultiplier = 0;
        let modalMode = 'confirm';

        function showModal(title, body, mode = 'confirm') {
            modalTitle.textContent = title;
            modalBody.innerHTML = body;
            modalMode = mode;
            modalCancelBtn.classList.toggle('hidden', mode === 'alert');
            modalConfirmBtn.textContent = mode === 'alert' ? 'OK' : 'Confirm';
            modal.classList.remove('hidden');
        }

        function hideModal() {
            modal.classList.add('hidden');
        }

        function handleAnswerSelection(event) {
            const btn = event.target.closest('.answer-btn');
            if (!btn) return;

            selectedAnswer = btn.dataset.answer;
            document.getElementById('chosen_answer_input').value = selectedAnswer;

            document.querySelectorAll('.answer-btn').forEach(b => b.classList.remove('ring-2', 'ring-indigo-500', 'bg-gray-100'));
            btn.classList.add('ring-2', 'ring-indigo-500', 'bg-gray-100');
        }

        async function handleFormSubmit(event) {
            const btn = event.target.closest('.submit-btn');
            if (!btn) return;

            if (!selectedAnswer) {
                showModal('Action Required', 'Please select an answer first.', 'alert');
                return;
            }

            selectedMultiplier = parseFloat(btn.dataset.multiplier);
            document.getElementById('multiplier_input').value = selectedMultiplier;

            const submit = () => {
                const form = document.getElementById('question-form');
                const formData = new FormData(form);
                
                quizContainer.innerHTML = '<div class="text-center p-12"><p class="text-lg font-semibold">Processing...</p></div>';

                fetch('process_answer.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    renderResultView(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    quizContainer.innerHTML = `<div class="text-center p-12"><p class="text-lg font-semibold text-red-500">An error occurred: ${error.message}. Please try again.</p></div>`;
                });
            };

            if (selectedMultiplier === 1.0) {
                submit();
            } else {
                const toolName = btn.dataset.toolName;
                const winAmount = (currentInvestment * selectedMultiplier).toLocaleString();
                const loseAmount = (currentInvestment * selectedMultiplier).toLocaleString();
                let title = `Confirm: ${toolName}`;
                let body = `You stand to win <span class="font-bold">$${winAmount}</span> or lose <span class="font-bold">$${loseAmount}</span>.<br><br>This is a one-time use item for this quiz.`;
                
                modalConfirmBtn.onclick = () => {
                    hideModal();
                    submit();
                };
                showModal(title, body, 'confirm');
            }
        }

        function renderResultView(result) {
            let answerButtonsHTML = '';
            ['A', 'B', 'C', 'D'].forEach(option => {
                const isChosen = (result.chosen_answer === option);
                const isCorrectAnswer = (result.correct_answer === option);
                let btnClass = 'text-left p-4 border rounded-lg ';

                if (isChosen && result.is_correct) btnClass += 'flash-green';
                else if (isChosen && !result.is_correct) btnClass += 'flash-red';
                else if (!isChosen && isCorrectAnswer) btnClass += 'correct-answer-highlight';

                answerButtonsHTML += `
                    <button type="button" disabled class="${btnClass}">
                        <span class="font-bold">${option})</span> ${currentQuestionData['option_' + option.toLowerCase()]}
                    </button>
                `;
            });

            const nextButtonHTML = result.is_finished
                ? `<a href="${result.next_url}" class="mt-6 inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-lg">See Final Results</a>`
                : `<button type="button" data-next-step="${parseInt(currentQuestionData.step) + 1}" class="next-question-btn mt-6 inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-lg">Next Question</button>`;

            const resultPanelHTML = `
                <div class="text-center p-6 rounded-lg ${result.is_correct ? 'bg-green-100' : 'bg-red-100'}">
                    <h3 class="text-2xl font-bold ${result.is_correct ? 'text-green-800' : 'text-red-800'}">
                        ${result.is_correct ? 'Correct!' : 'Incorrect.'}
                    </h3>
                    <p class="text-lg mt-2">You ${result.is_correct ? 'won' : 'lost'} <span class="font-bold">$${Math.abs(result.budget_won_lost).toLocaleString()}</span>.</p>
                    <p class="text-md mt-1">Your new score is <span class="font-bold">$${result.running_total.toLocaleString()}</span>.</p>
                    ${nextButtonHTML}
                </div>
            `;

            const resultViewHTML = `
                <div class="text-center mb-6">
                    <p class="text-sm font-semibold text-indigo-600">${currentQuestionData.category_name}</p>
                    <h2 class="text-2xl font-bold">Question ${currentQuestionData.step} Result</h2>
                    <p class="mt-4 text-lg">${currentQuestionData.question_text.replace(/\\r\\n/g, '<br>')}</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">${answerButtonsHTML}</div>
                ${resultPanelHTML}
            `;
            
            quizContainer.innerHTML = resultViewHTML;
        }

        async function handleNextQuestion(event) {
            const btn = event.target.closest('.next-question-btn');
            if (!btn) return;

            const nextStep = btn.dataset.nextStep;
            quizContainer.innerHTML = '<div class="text-center p-12"><p class="text-lg font-semibold">Loading next question...</p></div>';

            fetch(`get_question.php?step=${nextStep}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    // Update state for the new question
                    currentQuestionData = data.question;
                    currentInvestment = data.investment;
                    selectedAnswer = '';
                    renderQuestionView(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    quizContainer.innerHTML = `<div class="text-center p-12"><p class="text-lg font-semibold text-red-500">An error occurred: ${error.message}. Please try again.</p></div>`;
                });
        }

        function renderQuestionView(data) {
            const question = data.question;
            const toolkit = data.toolkit_used;

            const questionViewHTML = `
                <div class="text-center mb-6">
                    <p class="text-sm font-semibold text-indigo-600">${question.category_name}</p>
                    <h2 class="text-2xl font-bold">Question ${question.step} of 10</h2>
                    <p class="mt-4 text-lg">${question.question_text.replace(/\\r\\n/g, '<br>')}</p>
                </div>

                <div class="text-center bg-gray-100 p-4 rounded-lg mb-6">
                    <p class="text-md">Your Investment for this Category:</p>
                    <p class="text-3xl font-bold text-green-600">$${data.investment.toLocaleString()}</p>
                </div>

                <form id="question-form" action="process_answer.php" method="POST">
                    <input type="hidden" name="question_id" value="${question.id}">
                    <input type="hidden" name="step" value="${question.step}">
                    <input type="hidden" name="is_ajax" value="1">
                    <input type="hidden" name="chosen_answer" id="chosen_answer_input" value="">
                    <input type="hidden" name="multiplier" id="multiplier_input" value="">

                    <h3 class="text-lg font-semibold text-center mb-2">1. Choose your answer</h3>
                    <div id="answer-options" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                        <button type="button" data-answer="A" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"><span class="font-bold">A)</span> ${question.option_a}</button>
                        <button type="button" data-answer="B" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"><span class="font-bold">B)</span> ${question.option_b}</button>
                        <button type="button" data-answer="C" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"><span class="font-bold">C)</span> ${question.option_c}</button>
                        <button type="button" data-answer="D" class="answer-btn text-left p-4 border rounded-lg hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"><span class="font-bold">D)</span> ${question.option_d}</button>
                    </div>

                    <div class="p-4 rounded-lg bg-gray-800 text-white">
                        <h3 class="text-lg font-semibold text-center mb-3">2. Confirm & Submit your answer</h3>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <button type="button" data-multiplier="1.0" data-tool-name="Submit Answer" class="submit-btn bg-blue-500 hover:bg-blue-600 p-3 rounded-lg flex flex-col items-center justify-center">
                                <span class="font-bold text-lg">Submit Answer</span>
                                <span class="text-sm">(1x Multiplier)</span>
                            </button>
                            <button type="button" data-multiplier="0.5" data-tool-name="The A/B Test" ${toolkit.ab_test ? 'disabled' : ''} class="submit-btn bg-yellow-500 hover:bg-yellow-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                                <span class="font-bold text-lg">Use A/B Test</span>
                                <span class="text-sm">(0.5x Multiplier)</span>
                            </button>
                            <button type="button" data-multiplier="2.0" data-tool-name="Strong Insight" ${toolkit.strong_insight ? 'disabled' : ''} class="submit-btn bg-purple-500 hover:bg-purple-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                                <span class="font-bold text-lg">Use Strong Insight</span>
                                <span class="text-sm">(2x Multiplier)</span>
                            </button>
                            <button type="button" data-multiplier="3.0" data-tool-name="The Big Idea" ${toolkit.big_idea ? 'disabled' : ''} class="submit-btn bg-red-500 hover:bg-red-600 p-3 rounded-lg flex flex-col items-center justify-center disabled:bg-gray-500 disabled:cursor-not-allowed">
                                <span class="font-bold text-lg">Use The Big Idea</span>
                                <span class="text-sm">(3x Multiplier)</span>
                            </button>
                        </div>
                    </div>
                </form>
            `;
            quizContainer.innerHTML = questionViewHTML;
        }

        // Initial event listeners
        quizContainer.addEventListener('click', handleAnswerSelection);
        quizContainer.addEventListener('click', handleFormSubmit);
        quizContainer.addEventListener('click', handleNextQuestion);
        modalCancelBtn.addEventListener('click', hideModal);
        modalConfirmBtn.addEventListener('click', () => {
            if (modalMode === 'alert') hideModal();
        });
    });
    </script>
    <?php
    include '_footer.php';

} else {
    // --- Handle Budget Allocation Form Submission (POST) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $allocations = $_POST['allocations'] ?? [];
        $total_allocation = 0;
        $processed_allocations = [];

        foreach ($allocations as $category_id => $amount) {
            $amount = (int)str_replace(',', '', $amount);
            if ($amount < 0 || $amount % 5000 !== 0 || $amount > 50000) { // Validation updated to 5000
                die("Invalid allocation amount detected. Must be in increments of $5,000 and not exceed $50,000.");
            }
            $total_allocation += $amount;
            $processed_allocations[(int)$category_id] = $amount;
        }

        if ($total_allocation !== 100000) {
            die("Total allocation must be exactly $100,000.");
        }

        $json_allocations = json_encode($processed_allocations);

        $stmt = $conn->prepare("INSERT INTO thread_user_budgets (user_id, quiz_id, allocations) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $user_id, $quiz_id, $json_allocations);
        if ($stmt->execute()) {
            // Clear old quiz session data before starting fresh
            unset($_SESSION['quiz_questions']);
            unset($_SESSION['quiz_budget_allocations']);
            unset($_SESSION['quiz_toolkit_used']);
            unset($_SESSION['running_total']);

            header("Location: quiz.php?step=1");
            exit();
        } else {
            die("Error saving budget. Please try again.");
        }
    }

    // --- Display Budget Allocation Form (GET) ---
    $category_sql = "SELECT c.id, c.name FROM thread_categories c JOIN thread_questions q ON c.id = q.category_id WHERE q.quiz_id = ? GROUP BY c.id, c.name ORDER BY c.id ASC LIMIT 10";
    $stmt = $conn->prepare($category_sql);
    $stmt->bind_param("i", $quiz_id);
    $stmt->execute();
    $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();

    include '_header.php';
    ?>
    <main class="bg-white p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
        <h2 class="text-2xl font-bold mb-2 text-center">The Strategy: Allocate Your Budget</h2>
        <p class="text-center text-gray-600 mb-6">Allocate your <span class="font-bold">$100,000</span> budget across this week's 10 categories. Allocations must be in increments of $5,000.</p>

        <form action="quiz.php" method="POST" id="budget-form">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6 mb-6">
                <?php $category_number = 1; ?>
                <?php foreach ($categories as $category): ?>
                    <div class="category-allocation-item">
                        <div class="flex justify-between items-center mb-1">
                            <label for="cat-<?php echo $category['id']; ?>" class="block text-sm font-bold text-gray-800"><?php echo $category_number++; ?>. <?php echo htmlspecialchars($category['name']); ?></label>
                            <span class="text-sm font-semibold text-indigo-600">$<span id="val-<?php echo $category['id']; ?>">10,000</span></span>
                        </div>
                        <input type="range" name="allocations[<?php echo $category['id']; ?>]" id="cat-<?php echo $category['id']; ?>" class="budget-input w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer" value="10000" min="0" max="50000" step="5000">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-gray-100 rounded-lg p-4 sticky bottom-4 border-t-4 border-indigo-500 shadow-lg">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-lg font-semibold">Total Allocated: <span id="total-allocated" class="font-bold text-indigo-600">$100,000</span></p>
                        <p class="text-sm">Remaining: <span id="remaining-budget" class="font-bold text-green-600">$0</span></p>
                    </div>
                    <button type="submit" id="submit-budget" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline disabled:bg-gray-400">
                        Lock In Budget
                    </button>
                </div>
                <div id="allocation-error" class="text-red-500 text-sm mt-2 text-center font-bold hidden"></div>
            </div>
        </form>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('budget-form');
            const inputs = form.querySelectorAll('.budget-input');
            const totalAllocatedEl = document.getElementById('total-allocated');
            const remainingBudgetEl = document.getElementById('remaining-budget');
            const submitButton = document.getElementById('submit-budget');
            const errorMessageEl = document.getElementById('allocation-error');
            const totalBudget = 100000;
            const maxCategoryAllocation = 50000;

            function updateTotals() {
                let currentTotal = 0;
                let hasCategoryError = false;

                inputs.forEach(input => {
                    const value = parseInt(input.value) || 0;
                    currentTotal += value;
                    if (value > maxCategoryAllocation) {
                        hasCategoryError = true;
                    }
                });

                const remaining = totalBudget - currentTotal;

                totalAllocatedEl.textContent = '$' + currentTotal.toLocaleString();
                remainingBudgetEl.textContent = '$' + remaining.toLocaleString();

                if (currentTotal === totalBudget && !hasCategoryError) {
                    submitButton.disabled = false;
                    errorMessageEl.classList.add('hidden');
                    totalAllocatedEl.classList.remove('text-red-500');
                    totalAllocatedEl.classList.add('text-indigo-600');
                } else {
                    submitButton.disabled = true;
                    if (hasCategoryError) {
                        errorMessageEl.textContent = 'Error: No single category can exceed $' + maxCategoryAllocation.toLocaleString() + '.';
                        errorMessageEl.classList.remove('hidden');
                        totalAllocatedEl.classList.add('text-red-500');
                    } else if (currentTotal > totalBudget) {
                        errorMessageEl.textContent = 'Total allocation must be exactly $100,000. You are over by $' + (currentTotal - totalBudget).toLocaleString() + '.';
                        errorMessageEl.classList.remove('hidden');
                        totalAllocatedEl.classList.add('text-red-500');
                    } else {
                        errorMessageEl.textContent = 'Total allocation must be exactly $100,000. You have $' + remaining.toLocaleString() + ' left to allocate.';
                        errorMessageEl.classList.remove('hidden');
                        totalAllocatedEl.classList.remove('text-red-500');
                        totalAllocatedEl.classList.add('text-indigo-600');
                    }
                }
            }

            inputs.forEach(input => {
                const valueDisplay = document.getElementById('val-' + input.id.split('-')[1]);
                
                const updateValueDisplay = () => {
                    valueDisplay.textContent = (parseInt(input.value) || 0).toLocaleString();
                };

                input.addEventListener('input', () => {
                    updateValueDisplay();
                    updateTotals();
                });

                updateValueDisplay();
            });

            updateTotals();
        });
    </script>
    <?php
    include '_footer.php';
}
?>