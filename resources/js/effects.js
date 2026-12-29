export function replay(element, className) {
    element.classList.remove(className);
    void element.offsetWidth;
    element.classList.add(className);
}

function shower(className, pieces, life) {
    const layer = document.createElement('div');
    layer.className = className;
    layer.setAttribute('aria-hidden', 'true');
    layer.append(...pieces);
    document.body.append(layer);
    setTimeout(() => layer.remove(), life);
}

export function celebrate() {
    const colours = ['#ffc93c', '#c23b1e', '#24713a', '#1f5fae', '#8d2f73'];
    shower('confetti', Array.from({ length: 60 }, (_, i) => {
        const piece = document.createElement('i');
        piece.style.cssText = `left:${Math.random() * 100}%;background:${colours[i % colours.length]};animation-duration:${2 + Math.random() * 2}s;animation-delay:${Math.random() * 0.8}s`;
        return piece;
    }), 5000);
}

/** Emoji terapung dari bawah skrin selepas jawapan betul. */
export function burst(emojis, count = 14) {
    shower('burst', Array.from({ length: count }, (_, i) => {
        const piece = document.createElement('span');
        piece.textContent = emojis[i % emojis.length];
        piece.style.cssText = `left:${5 + Math.random() * 90}%;font-size:${1.6 + Math.random() * 1.8}rem;animation-delay:${Math.random() * 0.35}s`;
        return piece;
    }), 2600);
}
