<?php
// how-to-play.php - Explains the game mechanics.

require_once 'auth_check.php';
include '_header.php';
?>
<style>
    .mock-ui {
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        padding: 1.5rem;
        background-color: #f9fafb;
        pointer-events: none; /* Make it non-interactive */
    }
</style>

<main class="bg-white p-4 md:p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
    <h2 class="text-3xl font-bold text-center mb-6 font-logo">How to Play Put Your Money</h2>

    <div class="space-y-8 text-gray-700">
        
        <!-- The Goal -->
        <section>
            <h3 class="text-2xl font-bold mb-2 text-indigo-600">The Goal</h3>
            <p>The goal is simple: finish the week with the highest score. This is a test of both your industry knowledge and your strategic nerve. You're not just answering questions; you're investing in your own confidence.</p>
        </section>

        <!-- Step 1: Allocation -->
        <section>
            <h3 class="text-2xl font-bold mb-2 text-indigo-600">Step 1: The Strategy (Allocate Your Budget)</h3>
            <p class="mb-4">Each week, you start with a fresh <span class="font-bold">$100,000 "client budget"</span>. Before the quiz begins, you must allocate this entire budget across the 10 categories for the week. Put more money where you're confident, and less where you're not. You must allocate exactly $100,000 in increments of $5,000 to begin.</p>
            
            <div class="mock-ui">
                <h4 class="text-lg font-bold mb-4 text-center">Allocation Example</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-sm font-bold text-gray-800">1. The Client Brief</label>
                            <span class="text-sm font-semibold text-blue-600">$20,000</span>
                        </div>
                        <input type="range" value="20000" min="0" max="50000" step="5000" class="w-full h-2 bg-gray-300 rounded-lg appearance-none cursor-pointer">
                    </div>
                    <div>
                        <div class="flex justify-between items-center mb-1">
                            <label class="block text-sm font-bold text-gray-800">2. Strategy Lab</label>
                            <span class="text-sm font-semibold text-blue-600">$5,000</span>
                        </div>
                        <input type="range" value="5000" min="0" max="50000" step="5000" class="w-full h-2 bg-gray-300 rounded-lg appearance-none cursor-pointer">
                    </div>
                </div>
            </div>
        </section>

        <!-- Step 2: Execution -->
        <section>
            <h3 class="text-2xl font-bold mb-2 text-indigo-600">Step 2: The Execution (Answer & Leverage)</h3>
            <p class="mb-4">For each question, you'll first select your answer (A, B, C, or D). Then, before you submit, you must choose how to leverage your investment for that category using your <span class="font-bold">Strategy Toolkit</span>. Here are your options:</p>

            <div class="space-y-4 mb-6">
                <div class="p-4 rounded-lg border border-blue-200 bg-blue-50">
                    <h4 class="font-bold text-lg text-blue-800">1. Submit Answer (1x Multiplier)</h4>
                    <p class="text-blue-700">This is the standard submission. If you're correct, you win the amount you invested in the category. If you're incorrect, you lose that amount.</p>
                </div>
                <div class="p-4 rounded-lg border border-yellow-200 bg-yellow-50">
                    <h4 class="font-bold text-lg text-yellow-800">2. Use A/B Test (0.5x Multiplier) - <span class="italic">One-time use</span></h4>
                    <p class="text-yellow-700">Feeling unsure? This is your safety net. It cuts your risk in half. You will only win or lose <span class="font-bold">half</span> of your investment for the question.</p>
                </div>
                <div class="p-4 rounded-lg border border-purple-200 bg-purple-50">
                    <h4 class="font-bold text-lg text-purple-800">3. Use Strong Insight (2x Multiplier) - <span class="italic">One-time use</span></h4>
                    <p class="text-purple-700">Feeling confident? This option doubles your stake. You will win or lose <span class="font-bold">double</span> your investment for the question.</p>
                </div>
                <div class="p-4 rounded-lg border border-red-200 bg-red-50">
                    <h4 class="font-bold text-lg text-red-800">4. Use The Big Idea (3x Multiplier) - <span class="italic">One-time use</span></h4>
                    <p class="text-red-700">Absolutely certain you've nailed it? This is the high-risk, high-reward play. You will win or lose <span class="font-bold">triple</span> your investment for the question.</p>
                </div>
            </div>

            <div class="mock-ui">
                <h4 class="text-lg font-bold mb-4 text-center">Toolkit Example</h4>
                <div class="p-4 rounded-lg bg-gray-800 text-white">
                    <h3 class="text-lg font-semibold text-center mb-3">2. Confirm & Submit your answer</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <!-- 1x -->
                        <div class="bg-blue-500 p-3 rounded-lg flex flex-col items-center justify-center text-center">
                            <span class="font-bold text-lg">Submit Answer</span>
                            <span class="text-sm">(1x Multiplier)</span>
                            <hr class="w-full border-blue-300 my-2">
                            <p class="text-xs">The default option. Win or lose the amount you invested.</p>
                        </div>
                        <!-- 0.5x -->
                        <div class="bg-yellow-500 p-3 rounded-lg flex flex-col items-center justify-center text-center">
                            <span class="font-bold text-lg">Use A/B Test</span>
                            <span class="text-sm">(0.5x Multiplier)</span>
                            <hr class="w-full border-yellow-300 my-2">
                            <p class="text-xs">Feeling unsure? Play it safe. Win or lose <span class="font-bold">half</span> your investment. (One-time use).</p>
                        </div>
                        <!-- 2x -->
                        <div class="bg-purple-500 p-3 rounded-lg flex flex-col items-center justify-center text-center">
                            <span class="font-bold text-lg">Use Strong Insight</span>
                            <span class="text-sm">(2x Multiplier)</span>
                            <hr class="w-full border-purple-300 my-2">
                            <p class="text-xs">Feeling confident? Go for it. Win or lose <span class="font-bold">double</span> your investment. (One-time use).</p>
                        </div>
                        <!-- 3x -->
                        <div class="bg-red-500 p-3 rounded-lg flex flex-col items-center justify-center text-center">
                            <span class="font-bold text-lg">Use The Big Idea</span>
                            <span class="text-sm">(3x Multiplier)</span>
                            <hr class="w-full border-red-300 my-2">
                            <p class="text-xs">Absolutely certain? Go all in. Win or lose <span class="font-bold">triple</span> your investment. (One-time use).</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Step 3: The Results -->
        <section>
            <h3 class="text-2xl font-bold mb-2 text-indigo-600">Step 3: The Results</h3>
            <p>After each question, you'll see immediately if you were correct and how your score was affected. After the final question, you'll be taken to the summary page to see your final rank and review the answers in the Post-Campaign Analysis.</p>
        </section>

        <!-- Step 4: Earn Badges -->
        <section>
            <h3 class="text-2xl font-bold mb-2 text-indigo-600">Step 4: Earn Badges</h3>
            <p>As you play, you'll earn special badges for achieving certain milestones and demonstrating your expertise. These badges are a testament to your strategic prowess and knowledge. You can view all possible badges on the <a href="badges.php" class="text-blue-600 hover:underline">Badges page</a> and track your earned badges on your profile.</p>
        </section>

    </div>
</main>

<?php
include '_footer.php';
?>
