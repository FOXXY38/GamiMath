import { burst, replay } from './effects';
import { postJson } from './http';
import { Board } from './lazim';
import { effect, hush, say } from './sound';

// Ramai murid belum lancar membaca, jadi maklum balas menggunakan emoji dan suara.
const RIGHT = ['😍', '🥳', '🤩', '😎', '🎉'];
const WRONG = ['🤔', '😮', '🙈'];

export function initQuiz(root) {
    const $ = (name) => root.querySelector(`[data-${name}]`);
    const total = Number(root.dataset.total ?? 0); // 0: latihan tanpa penghujung
    const submit = root.querySelector('[data-key="hantar"]');
    const turtle = $('turtle');
    const board = new Board($('board'), (value) => { submit.disabled = value === null || state !== 'menjawab'; });

    let state = 'menjawab'; // menjawab | menghantar | maklumbalas
    let index = Number(root.dataset.index);
    let result = null;

    function ask(question) {
        state = 'menjawab';
        root.dataset.op = question.operation;
        $('expression').textContent = question.expression;
        $('counter').textContent = total ? `${index + 1} / ${total}` : `${index + 1}`;
        turtle.dataset.now = 'biasa';
        caption(null);
        show('feedback', false);
        show('keypad', !question.choices);
        show('bubbles', Boolean(question.choices));
        board.load(question);
        board.setTyping(!question.choices);

        $('bubbles').replaceChildren(...(question.choices ?? []).map((choice) => {
            const bubble = document.createElement('button');
            bubble.type = 'button';
            bubble.className = 'bubble';
            bubble.textContent = choice;
            bubble.addEventListener('click', () => {
                if (state !== 'menjawab') return;
                bubble.classList.add('is-popped');
                send(choice);
            });
            return bubble;
        }));
    }

    function show(name, visible) {
        $(name).hidden = !visible;
    }

    function press(key) {
        if (state !== 'menjawab' || $('keypad').hidden) return;
        if (key === 'hantar') {
            if (board.value() !== null) send(board.value());
            return;
        }
        effect('tekan');
        board.press(key);
    }

    async function send(answer) {
        state = 'menghantar';
        submit.disabled = true;
        show('quiz-error', false);

        try {
            const response = await postJson(root.dataset.answerUrl, { quiz: root.dataset.quiz, index, answer });

            // Sesi berubah di tab lain atau telah tamat: muat semula keadaan sebenar.
            if ([401, 409, 419].includes(response.status)) return window.location.reload();
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            result = await response.json();
        } catch {
            state = 'menjawab';
            submit.disabled = board.value() === null;
            root.querySelectorAll('.is-popped').forEach((bubble) => bubble.classList.remove('is-popped'));
            show('quiz-error', true);
            return;
        }
        react();
    }

    function react() {
        state = 'maklumbalas';
        const { correct, given } = result;

        // Latihan Bebas tiada bar kemajuan, XP atau kiraan jawapan betul.
        if ($('progress')) {
            const percent = `${((index + 1) / total) * 100}%`;
            $('progress').setAttribute('aria-valuenow', index + 1);
            $('progress-fill').style.width = percent;
            $('progress-turtle').style.left = percent;
            $('xp').textContent = result.xp;
            if (correct) replay($('xp').parentElement, 'pop');
            $('streak').textContent = result.streak >= 2 ? `🔥 × ${result.streak}` : '';
        }
        turtle.dataset.now = correct ? 'gembira' : 'sokong';

        const panel = $('feedback');
        panel.style.background = correct ? '#d5f0d9' : '#ffeec4';
        $('feedback-emoji').textContent = correct ? RIGHT[index % RIGHT.length] : WRONG[index % WRONG.length];
        $('feedback-mark').textContent = correct ? '✅' : '❌';
        $('feedback-given').textContent = given;
        $('feedback-status').textContent = correct ? 'Betul' : `Belum tepat. Jawapannya ${result.correct_answer}`;
        $('next').setAttribute('aria-label', result.next ? 'Soalan seterusnya' : 'Lihat keputusan');
        $('next').textContent = result.next ? '➡️' : '🎁';

        show('keypad', false);
        show('bubbles', false);
        show('feedback', true);
        $('next').focus({ preventScroll: true });
        board.setTyping(false);
        effect(correct ? 'betul' : 'salah');

        if (correct) {
            burst([RIGHT[index % RIGHT.length], '⭐', '🎉']);
            board.fill('answer', result.correct_answer);
            say(`Betul! ${result.solution.say}`);
        } else {
            replay($('board'), 'nudge');
            teach('Belum tepat. Jom kita kira.');
        }
    }

    async function teach(before = null) {
        caption({ show: '👣', say: '' });
        const finished = await board.teach(result.solution, caption, { before });
        if (finished) caption({ show: `${result.expression} = ${result.correct_answer}`, say: '' });
    }

    function caption(step) {
        show('caption', step !== null);
        if (!step) return;
        $('caption-show').textContent = step.show;
        $('caption-say').textContent = step.say;
    }

    function goNext() {
        if (state !== 'maklumbalas') return;
        hush();
        board.stop();
        if (!result.next) return window.location.assign(root.dataset.resultUrl);
        index = result.next.index;
        ask(result.next);
        replay($('board'), 'pop');
    }

    root.querySelectorAll('[data-key]').forEach((button) => button.addEventListener('click', () => press(button.dataset.key)));
    $('next').addEventListener('click', goNext);
    $('teach').addEventListener('click', () => teach());
    onKeyboard(press);

    ask(JSON.parse(root.dataset.question));
}

/** Papan kekunci komputer: digit, Backspace dan Enter. */
export function onKeyboard(press) {
    document.addEventListener('keydown', (event) => {
        if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
        if (/^\d$/.test(event.key)) press(event.key);
        else if (event.key === 'Backspace') press('padam');
        // Enter pada butang yang difokus sudah mencetuskan klik.
        else if (event.key === 'Enter' && !event.target.closest('a, button')) press('hantar');
        else if (event.key === 'Enter' && event.target.matches('[data-key]')) {
            event.preventDefault();
            press('hantar');
        }
    });
}
