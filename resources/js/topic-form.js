import { postJson } from './http';

export function initTopicForm(form) {
    const presets = JSON.parse(form.querySelector('[data-preset-values]').textContent);
    const presetBox = form.querySelector('[data-presets]');
    const preview = form.querySelector('[data-preview]');
    const { min_value: min, max_value: max } = form.elements;
    let timer;
    let latest = 0;

    const operation = () => form.querySelector('[name="operation_type"]:checked');
    const year = () => form.querySelector('[name="year_level"]:checked').value;

    function renderOptions() {
        form.dataset.op = operation().value;
        form.querySelector('[data-range-hint]').textContent = operation().dataset.hint;
        form.dispatchEvent(new Event('operasi'));

        presetBox.replaceChildren(...Object.entries(presets[operation().dataset.family][year()]).map(([name, [low, high]]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm';
            button.textContent = `${name} (${low}–${high})`;
            button.addEventListener('click', () => {
                min.value = low;
                max.value = high;
                loadPreview();
            });
            return button;
        }));
    }

    function message(text) {
        const p = document.createElement('p');
        p.textContent = text;
        preview.replaceChildren(p);
    }

    async function loadPreview() {
        const request = ++latest;
        if (min.value === '' || max.value === '') return message('Isi julat nombor untuk melihat contoh soalan.');

        try {
            const response = await postJson(form.dataset.previewUrl, {
                operation_type: operation().value,
                year_level: year(),
                min_value: min.value,
                max_value: max.value,
            });
            const body = await response.json();
            if (request !== latest) return; // Jawapan lama, abaikan.
            if (response.status === 422) return message(Object.values(body.errors)[0][0]);
            if (!response.ok) throw new Error();

            const list = document.createElement('ul');
            list.className = 'grid gap-1.5 text-xl font-bold tabular-nums';
            list.append(...body.questions.map((question) => {
                const item = document.createElement('li');
                item.textContent = `${question.expression} = ${question.answer}`;
                return item;
            }));
            preview.replaceChildren(list);
        } catch {
            if (request === latest) message('Contoh tidak dapat dimuatkan. Cuba lagi.');
        }
    }

    form.addEventListener('change', (event) => {
        if (['operation_type', 'year_level'].includes(event.target.name)) {
            renderOptions();
            loadPreview();
        }
    });
    [min, max].forEach((input) => input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(loadPreview, 350);
    }));
    form.querySelector('[data-preview-again]').addEventListener('click', loadPreview);

    initCustomQuestions(form);
    renderOptions();
    loadPreview();
}

const CALCULATE = {
    tambah: (a, b) => a + b,
    tolak: (a, b) => (a >= b ? a - b : null),
    darab: (a, b) => a * b,
    bahagi: (a, b) => (b > 0 && a % b === 0 ? a / b : null),
};

/** Soalan sendiri: guru menulis dua nombor, jawapan dikira terus. */
function initCustomQuestions(form) {
    const list = form.querySelector('[data-custom-list]');
    const template = form.querySelector('[data-custom-row]');
    const add = form.querySelector('[data-custom-add]');
    const limit = Number(list.dataset.max);
    const operation = () => form.querySelector('[name="operation_type"]:checked');

    function refresh() {
        [...list.children].forEach((row, index) => {
            const [left, right] = row.querySelectorAll('input');
            left.name = `questions[${index}][left]`;
            right.name = `questions[${index}][right]`;
            left.setAttribute('aria-label', `Soalan ${index + 1}, nombor pertama`);
            right.setAttribute('aria-label', `Soalan ${index + 1}, nombor kedua`);
            row.querySelector('[data-number]').textContent = `${index + 1}.`;
            row.querySelector('[data-symbol]').textContent = operation().dataset.symbol;

            const filled = left.value !== '' && right.value !== '';
            const answer = filled ? CALCULATE[operation().value](Number(left.value), Number(right.value)) : '';
            row.querySelector('[data-answer]').textContent = answer ?? (operation().value === 'bahagi' ? 'ada baki' : 'negatif');
            row.querySelector('[data-answer]').classList.toggle('text-error', answer === null);
        });
        add.disabled = list.children.length >= limit;
    }

    function addRow() {
        list.append(template.content.cloneNode(true));
        refresh();
        return list.lastElementChild.querySelector('input');
    }

    function switchSource() {
        const custom = form.querySelector('[name="question_source"]:checked').value === 'sendiri';
        form.querySelectorAll('[data-source]').forEach((section) => {
            const visible = section.dataset.source === (custom ? 'sendiri' : 'rawak');
            section.hidden = !visible;
            // Medan tersembunyi tidak dihantar dan tidak menghalang simpanan.
            section.querySelectorAll('input').forEach((input) => { input.disabled = !visible; });
        });
        if (custom && list.children.length === 0) for (let i = 0; i < 5; i++) addRow();
    }

    add.addEventListener('click', () => addRow().focus());
    list.addEventListener('input', refresh);
    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-custom-remove]');
        if (!remove) return;
        remove.closest('li').remove();
        refresh();
    });
    form.addEventListener('operasi', refresh);
    form.querySelectorAll('[name="question_source"]').forEach((radio) => radio.addEventListener('change', switchSource));

    refresh();
    switchSource();
}
