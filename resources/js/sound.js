import { loadVoice, speak, stopVoice } from './voice';

// Suara, kesan bunyi dan muzik latar. Pilihan murid diingati dalam pelayar.
const read = (key) => { try { return localStorage.getItem(key); } catch { return null; } };
const save = (key, value) => { try { localStorage.setItem(key, value); } catch { /* mod peribadi */ } };
export const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const MUSIC_VOLUME = 0.22;

let voiceOn = read('gamimath.suara') !== 'tutup';
let musicOn = read('gamimath.muzik') !== 'tutup';
let context;
let music;

let turn = 0;

/** Selesai apabila ayat habis disebut. Tanpa suara, beri masa untuk melihat langkah. */
export async function say(text) {
    hush();
    const mine = turn;
    const isCurrent = () => mine === turn;

    if (voiceOn && context) {
        duck(true);
        const spoken = await speak(context, text, isCurrent);
        if (!isCurrent()) return;
        duck(false);
        if (spoken) return;
    }
    await wait(Math.min(4500, 900 + text.length * 32));
}

export function hush() {
    turn++;
    stopVoice();
    duck(false);
}

function duck(quiet) {
    if (music) music.volume = quiet ? MUSIC_VOLUME / 4 : MUSIC_VOLUME;
}

const EFFECTS = {
    tekan: [[660, 0, 0.05]],
    betul: [[523, 0, 0.14], [659, 0.1, 0.14], [784, 0.2, 0.14], [1047, 0.3, 0.3]],
    salah: [[330, 0, 0.2], [262, 0.18, 0.32]],
    peti: [[392, 0, 0.12], [523, 0.1, 0.12], [659, 0.2, 0.12], [784, 0.3, 0.12], [1047, 0.4, 0.5]],
};

export function effect(name) {
    if (!voiceOn || !context) return;
    if (context.state === 'suspended') context.resume();

    EFFECTS[name].forEach(([pitch, delay, length]) => {
        const start = context.currentTime + delay;
        const tone = context.createOscillator();
        const gain = context.createGain();
        tone.type = 'triangle';
        tone.frequency.value = pitch;
        gain.gain.setValueAtTime(0, start);
        gain.gain.linearRampToValueAtTime(name === 'tekan' ? 0.06 : 0.16, start + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.001, start + length);
        tone.connect(gain).connect(context.destination);
        tone.start(start);
        tone.stop(start + length + 0.05);
    });
}

function playMusic() {
    if (!music || !musicOn || document.hidden) return;
    music.play().catch(() => {
        // Pelayar hanya membenarkan bunyi selepas sentuhan pertama.
        const start = () => {
            ['pointerdown', 'keydown'].forEach((type) => document.removeEventListener(type, start));
            if (musicOn) music.play().catch(() => {});
        };
        ['pointerdown', 'keydown'].forEach((type) => document.addEventListener(type, start));
    });
}

async function initMusic(url) {
    // Dimuatkan penuh dahulu supaya boleh disambung walaupun pelayan tidak menyokong permintaan separa.
    const response = await fetch(url).catch(() => null);
    if (!response?.ok) return;
    music = new Audio(URL.createObjectURL(await response.blob()));
    music.loop = true;
    music.volume = MUSIC_VOLUME;

    // Sambung dari tempat yang sama apabila bertukar halaman.
    const position = Number(sessionStorage.getItem('gamimath.muzik.masa')) || 0;
    music.addEventListener('loadedmetadata', () => { music.currentTime = position % music.duration; }, { once: true });
    window.addEventListener('pagehide', () => sessionStorage.setItem('gamimath.muzik.masa', music.currentTime));
    document.addEventListener('visibilitychange', () => (document.hidden ? music.pause() : playMusic()));
    playMusic();
}

export function initSound() {
    window.addEventListener('pagehide', hush);

    const voiceButton = document.querySelector('[data-toggle-voice]');
    const musicButton = document.querySelector('[data-toggle-music]');
    if (!voiceButton) return;

    if (window.AudioContext) {
        context = new AudioContext();
        loadVoice(context, voiceButton.dataset.toggleVoice);
    }

    const paint = () => {
        voiceButton.setAttribute('aria-pressed', voiceOn);
        musicButton.setAttribute('aria-pressed', musicOn);
    };

    voiceButton.addEventListener('click', () => {
        voiceOn = !voiceOn;
        save('gamimath.suara', voiceOn ? 'buka' : 'tutup');
        if (voiceOn) effect('tekan');
        else hush();
        paint();
    });
    musicButton.addEventListener('click', () => {
        musicOn = !musicOn;
        save('gamimath.muzik', musicOn ? 'buka' : 'tutup');
        if (musicOn) playMusic();
        else music?.pause();
        paint();
    });

    initMusic(musicButton.dataset.toggleMusic);
    paint();
}
