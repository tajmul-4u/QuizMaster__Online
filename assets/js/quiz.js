/* ============================================================
   assets/js/quiz.js
   Quiz-taking page helpers (timer, progress, answered counter,
   submit warning). Loaded only on take_quiz.php.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
    var timerEl = document.getElementById('quizTimer');
    var form = document.getElementById('quizForm');
    var submitBtn = document.getElementById('submitQuizBtn');
    var answeredCountEl = document.getElementById('answeredCount');
    var progressFill = document.getElementById('quizProgress');

    if (!timerEl) {
        return;
    }

    // Count of total questions (from radio buttons).
    var totalQuestions = document.querySelectorAll('.quiz-radio').length
        ? new Set(Array.prototype.map.call(document.querySelectorAll('.quiz-radio'), function (r) {
            return r.name;
        })).size
        : 0;

    // --- Timer ----------------------------------------------------------
    var remaining = parseInt(timerEl.getAttribute('data-seconds'), 10);
    if (isNaN(remaining) || remaining < 0) {
        remaining = 0;
    }

    function updateDisplay() {
        var m = Math.floor(remaining / 60);
        var s = remaining % 60;
        timerEl.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }

    function tick() {
        if (remaining <= 0) {
            clearInterval(intervalId);
            timerEl.textContent = '00:00';
            if (form) {
                form.submit();
            }
            return;
        }
        remaining--;
        updateDisplay();
    }

    updateDisplay();
    var intervalId = setInterval(tick, 1000);

    // --- Answered counter + progress bar --------------------------------
    function updateProgress() {
        var answered = document.querySelectorAll('.quiz-radio:checked').length;
        if (answeredCountEl) {
            answeredCountEl.textContent = answered;
        }
        if (progressFill && totalQuestions > 0) {
            var pct = Math.round((answered / totalQuestions) * 100);
            progressFill.style.width = pct + '%';
        }
    }

    var radios = document.querySelectorAll('.quiz-radio');
    radios.forEach(function (r) {
        r.addEventListener('change', updateProgress);
    });
    updateProgress();

    // --- Submit confirmation --------------------------------------------
    if (submitBtn && form) {
        submitBtn.addEventListener('click', function (e) {
            var ok = confirm('Are you sure you want to submit the quiz? You cannot change your answers after submission.');
            if (!ok) {
                e.preventDefault();
            }
        });
    }
});
