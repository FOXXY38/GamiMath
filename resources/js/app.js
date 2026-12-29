import { celebrate } from './effects';
import { initLearn } from './learn';
import { initQuiz } from './quiz';
import { initChest } from './reward';
import { initSound } from './sound';
import { initTopicForm } from './topic-form';

document.querySelectorAll('[data-open-dialog]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.openDialog).showModal());
});

initSound();

const start = (selector, init) => {
    const element = document.querySelector(selector);
    if (element) init(element);
};

start('[data-quiz]', initQuiz);
start('[data-lesson]', initLearn);
start('[data-chest]', initChest);
start('[data-topic-form]', initTopicForm);
start('[data-celebrate]', celebrate);
