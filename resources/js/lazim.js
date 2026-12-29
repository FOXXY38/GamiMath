import { say, wait } from './sound';
import { replay } from './effects';

const PLACES = ['Sa', 'Puluh', 'Ratus', 'Ribu', 'P. Ribu', 'R. Ribu', 'Juta'];

/**
 * Papan bentuk lazim. Petak dinamakan "baris:lajur"; lajur 0 ialah rumah sa.
 * Langkah pengiraan datang daripada App\Services\StandardForm.
 */
export class Board {
    constructor(element, onChange = () => {}) {
        this.element = element;
        this.onChange = onChange;
        this.run = 0;
    }

    load(question) {
        this.run++;
        this.question = question;
        this.division = question.operation === 'bahagi';
        this.typed = this.division ? '' : [];
        this.cursor = 0;
        this.draw();
        this.paint();
    }

    get(name) {
        return this.element.querySelector(`[data-cell="${name}"]`);
    }

    draw() {
        const { top, bottom, symbol, width } = this.question;
        const lead = this.division ? String(bottom).length : 1;

        this.element.className = `lz${this.division ? ' is-division' : ''}`;
        this.element.style.setProperty('--n', width);
        this.element.style.setProperty('--lead', lead);
        this.element.style.setProperty('--all', width + lead);

        const rows = this.division ? ['head', 'answer', 'top'] : ['head', 'carry', 'top', 'bottom', 'answer'];
        this.element.replaceChildren(...rows.map((name) => this.row(name)));

        for (let i = 0; i < width; i++) this.get(`head:${i}`).textContent = PLACES[i];
        this.fill('top', top);
        if (this.division) {
            const divisor = this.element.querySelector('[data-row="top"] .lz-lead');
            divisor.textContent = bottom;
            divisor.dataset.cell = 'bottom:0';
        } else {
            this.fill('bottom', bottom);
            this.element.querySelector('[data-row="bottom"] .lz-lead').textContent = symbol;
        }
    }

    row(name) {
        const row = document.createElement('div');
        row.className = 'lz-row';
        row.dataset.row = name;
        const lead = document.createElement('span');
        lead.className = 'lz-lead';
        row.append(lead);
        for (let column = this.question.width - 1; column >= 0; column--) {
            const cell = document.createElement('span');
            cell.className = 'lz-cell';
            cell.dataset.cell = `${name}:${column}`;
            if (name === 'answer' && !this.division) cell.addEventListener('click', () => this.moveTo(column));
            row.append(cell);
        }
        return row;
    }

    fill(row, number) {
        [...String(number)].reverse().forEach((digit, column) => { this.get(`${row}:${column}`).textContent = digit; });
    }

    // ---- Menaip jawapan ----

    moveTo(column) {
        if (!this.typing) return;
        this.cursor = column;
        this.paint();
    }

    setTyping(on) {
        this.typing = on;
        this.paint();
    }

    /** Tambah, tolak dan darab diisi dari rumah sa ke kiri; bahagi ditaip seperti biasa. */
    press(key) {
        const width = this.question.width;
        if (this.division) {
            if (key === 'padam') this.typed = this.typed.slice(0, -1);
            else if (this.typed.length < width) this.typed = this.typed === '0' ? key : this.typed + key;
        } else if (key === 'padam') {
            if (this.typed[this.cursor] === undefined && this.cursor > 0) this.cursor--;
            delete this.typed[this.cursor];
        } else {
            this.typed[this.cursor] = key;
            if (this.cursor < width - 1) this.cursor++;
        }
        this.paint();
    }

    /** Null selagi kosong atau ada lompang antara digit. */
    value() {
        if (this.division) return this.typed === '' ? null : Number(this.typed);
        const digits = Array.from(this.typed);
        while (digits.length && digits.at(-1) === undefined) digits.pop();
        return digits.length && !digits.includes(undefined) ? Number(digits.reverse().join('')) : null;
    }

    paint() {
        for (let column = 0; column < this.question.width; column++) {
            const cell = this.get(`answer:${column}`);
            cell.textContent = (this.division ? this.typed.at(-1 - column) : this.typed[column]) ?? '';
            const active = this.typing && (this.division ? column === 0 : column === this.cursor);
            cell.classList.toggle('is-active', Boolean(active));
        }
        const column = this.typing && !this.division ? this.cursor : null;
        this.element.querySelectorAll('[data-cell]').forEach((cell) => {
            cell.classList.toggle('is-column', column !== null && cell.dataset.cell.endsWith(`:${column}`));
        });
        this.onChange(this.value());
    }

    // ---- Menunjukkan langkah ----

    /** Kosongkan papan dan sediakan baris kerja. */
    prepare(solution) {
        this.typing = false;
        this.typed = this.division ? '' : [];
        this.draw();
        this.element.classList.add('is-teaching');
        const rows = solution.work_rows.map((name) => {
            const row = this.row(name);
            row.classList.add(name.startsWith('w') ? 'is-work' : 'is-partial');
            return row;
        });
        if (this.division) this.element.append(...rows);
        else this.element.querySelector('[data-row="answer"]').before(...rows);
    }

    focus(step) {
        this.element.querySelectorAll('.is-focus').forEach((cell) => cell.classList.remove('is-focus'));
        step.clear.forEach((row) => this.element.querySelectorAll(`[data-row="${row}"] .lz-cell`).forEach((cell) => { cell.textContent = ''; }));
        step.focus.forEach((name) => this.get(name)?.classList.add('is-focus'));
    }

    write({ cell: name, text }) {
        const cell = this.get(name);
        cell.textContent = text;
        cell.classList.add('is-focus');
        replay(cell, name.startsWith('carry') ? 'rise' : 'pop');
    }

    strike(step) {
        step.strike.forEach((name) => this.get(name).classList.add('is-struck'));
    }

    /** Main semua langkah. Pulangkan false jika dihentikan oleh soalan lain. */
    async teach(solution, onStep, { before = null } = {}) {
        const run = ++this.run;
        const stopped = () => run !== this.run;
        this.prepare(solution);
        if (before) await say(before);

        for (const step of solution.steps) {
            if (stopped()) return false;
            this.focus(step);
            onStep(step);
            const speaking = say(step.say);
            await wait(700);
            if (stopped()) return false;
            this.strike(step);
            step.write.forEach((write) => this.write(write));
            await speaking;
            await wait(350);
        }
        if (stopped()) return false;
        this.finish();
        return true;
    }

    finish() {
        this.element.classList.remove('is-teaching');
        this.element.querySelectorAll('.is-focus').forEach((cell) => cell.classList.remove('is-focus'));
    }

    stop() {
        this.run++;
    }
}
