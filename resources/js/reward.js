import { burst, celebrate } from './effects';
import { effect, say } from './sound';

/** Peti harta pada halaman keputusan: murid menekannya untuk membuka ganjaran. */
export function initChest(chest) {
    const button = chest.querySelector('[data-chest-open]');
    const loot = chest.querySelector('[data-chest-loot]');
    const xp = loot.querySelector('[data-count]');
    const target = Number(xp.dataset.count);

    button.hidden = false;
    loot.hidden = true;

    button.addEventListener('click', () => {
        button.hidden = true;
        loot.hidden = false;
        effect('peti');
        celebrate();
        burst(['⭐', '🪙', '🐚'], 18);
        say(chest.dataset.say);

        const start = performance.now();
        const tick = (now) => {
            const part = Math.min(1, (now - start) / 900);
            xp.textContent = Math.round(target * part);
            if (part < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
}
