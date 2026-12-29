import { burst, replay } from './effects';
import { Board } from './lazim';
import { onKeyboard } from './quiz';
import { effect, hush, say, wait } from './sound';

/** Belajar bentuk lazim: Gami menerangkan setiap langkah, murid mengisi petaknya. */
export function initLearn(root) {
    const $ = (name) => root.querySelector(`[data-${name}]`);
    const board = new Board($('board'));
    let answerKey = null; // petak yang sedang menunggu digit murid
    let run = 0;

    async function begin(lesson) {
        const current = ++run;
        const stopped = () => current !== run;
        $('expression').textContent = lesson.question.expression;
        $('done').hidden = true;
        $('keypad').hidden = false;
        $('turtle').dataset.now = 'biasa';
        dots(lesson.solution.steps.length, 0);
        board.load(lesson.question);
        board.prepare(lesson.solution);

        for (const [number, step] of lesson.solution.steps.entries()) {
            board.focus(step);
            $('caption-show').textContent = step.show;
            $('caption-say').textContent = step.say;
            dots(lesson.solution.steps.length, number);
            const speaking = say(step.say);

            // Pinjam dan kiraan langkau ditunjukkan sahaja; digit lain diisi oleh murid.
            const shown = step.write.length === 0 || step.strike.length > 0;
            if (shown) {
                await wait(700);
                if (stopped()) return;
                board.strike(step);
                step.write.forEach((write) => board.write(write));
                await speaking;
                await wait(300);
            } else {
                for (const write of step.write) {
                    await waitForDigit(write);
                    if (stopped()) return;
                }
            }
            if (stopped()) return;
        }

        board.finish();
        dots(lesson.solution.steps.length, lesson.solution.steps.length);
        $('caption-show').textContent = `${lesson.question.expression} = ${lesson.answer}`;
        $('caption-say').textContent = '';
        $('keypad').hidden = true;
        $('done').hidden = false;
        $('turtle').dataset.now = 'gembira';
        effect('betul');
        burst(['🎉', '⭐', '🐢']);
        say(lesson.solution.say);
        $('new').focus({ preventScroll: true });
    }

    function waitForDigit(write) {
        const cell = board.get(write.cell);
        cell.classList.add('is-active', 'is-focus');
        return new Promise((resolve) => {
            answerKey = (key) => {
                if (key !== write.text) {
                    effect('salah');
                    replay(cell, 'nudge');
                    return;
                }
                answerKey = null;
                cell.classList.remove('is-active');
                effect('tekan');
                board.write(write);
                resolve();
            };
        });
    }

    function dots(total, done) {
        $('dots').replaceChildren(...Array.from({ length: total }, (_, i) => {
            const dot = document.createElement('i');
            dot.className = i < done ? 'is-done' : i === done ? 'is-now' : '';
            return dot;
        }));
    }

    const press = (key) => { if (/^\d$/.test(key)) answerKey?.(key); };
    root.querySelectorAll('[data-key]').forEach((button) => button.addEventListener('click', () => press(button.dataset.key)));
    onKeyboard(press);

    $('new').addEventListener('click', async () => {
        hush();
        try {
            const response = await fetch(root.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            begin(await response.json());
        } catch {
            window.location.reload();
        }
    });

    begin(JSON.parse(root.dataset.lesson));
}
