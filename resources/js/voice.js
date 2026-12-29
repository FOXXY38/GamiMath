// Suara Melayu GamiMath (Piper). Semua klip berada dalam satu fail audio, dan
// suara.json menyimpan [bait mula, bilangan bait] bagi setiap klip:
// "ayat" ialah ayat penuh, "kata" perkataan di hujung ayat, "sambung" perkataan di tengah ayat.
import clips from './suara.json';

const PAUSE = { '.': 0.3, '!': 0.3, ',': 0.12, ':': 0.15 };
const LONGEST = Math.max(...Object.keys(clips.kata).map((name) => name.split(' ').length));

const isNumber = (word) => /^(sifar|satu|dua|tiga|empat|lima|enam|tujuh|lapan|sembilan|sepuluh|sebelas|seratus|seribu|belas|puluh|ratus|ribu)$/.test(word);

/** Frasa bernombor seperti "sama dengan tiga" tidak boleh memotong "sama dengan tiga puluh". */
const splitsNumber = (words, size) => size > 1 && !isNumber(words[0]) && isNumber(words[size - 1]) && isNumber(words[size] ?? '');

/** Guna rakaman ayat penuh jika ada; jika tidak, cantum klip dengan memilih yang terpanjang dahulu. */
export function clipsFor(text) {
    const parts = [];
    for (const [, sentence, end] of text.toLowerCase().replaceAll('-', ' ').matchAll(/([^.!:]+)([.!:]?)/g)) {
        const whole = clips.ayat[sentence.trim()];
        if (whole) {
            parts.push({ clip: whole, pause: PAUSE[end] ?? 0 });
            continue;
        }
        for (const [, phrase, comma] of sentence.matchAll(/([^,]+)(,?)/g)) {
            const words = phrase.trim().split(/\s+/).filter(Boolean);
            while (words.length) {
                let size = Math.min(LONGEST, words.length);
                while (size > 1 && (!clips.kata[words.slice(0, size).join(' ')] || splitsNumber(words, size))) size--;
                const name = words.splice(0, size).join(' ');
                const clip = (words.length || comma ? clips.sambung : clips.kata)[name];
                if (clip) parts.push({ clip, pause: 0.02 });
            }
            if (comma && parts.length) parts.at(-1).pause = PAUSE[','];
        }
        if (end && parts.length) parts.at(-1).pause = PAUSE[end];
    }
    return parts;
}

let recording; // Promise<ArrayBuffer|null>
let playing = [];

export function loadVoice(context, url) {
    recording = fetch(url)
        .then((response) => (response.ok ? response.arrayBuffer() : Promise.reject(new Error(`HTTP ${response.status}`))))
        .catch((error) => { console.warn('Klip suara gagal dimuatkan:', error); return null; });
}

/** Nyahkod satu klip sahaja, dan cari bunyi sebenar kerana setiap pelayar menambah senyap MP3 yang berbeza. */
async function decode(context, data, [from, size]) {
    const buffer = await context.decodeAudioData(data.slice(from, from + size));
    const samples = buffer.getChannelData(0);
    let first = 0;
    let last = samples.length - 1;
    while (first < last && Math.abs(samples[first]) < 0.01) first++;
    while (last > first && Math.abs(samples[last]) < 0.01) last--;
    return { buffer, start: first / buffer.sampleRate, length: (last - first) / buffer.sampleRate };
}

/** Selesai dengan true apabila ayat habis atau dihentikan; false jika bunyi tidak dapat dimainkan. */
export async function speak(context, text, isCurrent) {
    const limit = (promise, ms) => Promise.race([promise, new Promise((resolve) => setTimeout(resolve, ms))]);
    const data = await limit(recording, 4000);
    // Pelayar menahan bunyi sehingga murid menyentuh halaman.
    if (context.state !== 'running') await limit(context.resume(), 400);
    if (!isCurrent()) return true;

    const parts = clipsFor(text);
    if (!data || context.state !== 'running' || !parts.length) return false;

    const sounds = await Promise.all(parts.map(({ clip }) => decode(context, data, clip))).catch(() => null);
    if (!isCurrent()) return true;
    if (!sounds) return false;

    let at = context.currentTime + 0.25; // selepas permulaan kesan bunyi
    const begin = at;
    playing = sounds.map(({ buffer, start, length }, index) => {
        const source = context.createBufferSource();
        source.buffer = buffer;
        source.connect(context.destination);
        source.start(at, Math.max(0, start - 0.01), length + 0.03);
        at += length + parts[index].pause;
        return source;
    });
    await limit(new Promise((resolve) => { playing.at(-1).onended = resolve; }), (at - begin) * 1000 + 1500);
    return true;
}

export function stopVoice() {
    playing.forEach((source) => source.stop());
    playing = [];
}
