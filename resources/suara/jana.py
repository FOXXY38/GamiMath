"""Menjana klip suara GamiMath dengan Piper (sebutan Bahasa Melayu).

    pip install piper-tts lameenc
    python -m piper_tts.download_voices --download-dir <folder> id_ID-news_tts-medium
    python resources/suara/jana.py <folder>/id_ID-news_tts-medium.onnx

Piper belum ada suara Melayu. Suara Indonesia digunakan, tetapi teks ditukar kepada
fonem dengan peraturan Bahasa Melayu espeak-ng ("ms"): tiga -> tigə, puluh -> puloh.

frasa.json: "kata" ialah perkataan yang boleh dicantum menjadi sebarang ayat;
"ayat" ialah ayat lazim yang dirakam penuh supaya lebih lancar.
"""

import json
import sys
from multiprocessing import Pool
from pathlib import Path

import lameenc
import numpy as np
import onnxruntime
from piper_tts import PiperVoice
from piper_tts.config import SynthesisConfig

ROOT = Path(__file__).resolve().parents[2]
SPEED = SynthesisConfig(length_scale=1.12)  # perlahan sedikit untuk murid 7-9 tahun
SPOKEN = {"xp": "eks pi", "apa apa": "apa-apa"}
WORKERS = 6
voice = None


def load(model):
    global voice
    voice = PiperVoice.load(model)
    options = onnxruntime.SessionOptions()
    options.intra_op_num_threads = 2
    voice.session = onnxruntime.InferenceSession(model, options, providers=["CPUExecutionProvider"])
    voice.config.espeak_voice = "ms"
    # Hentian glotis (tolaʔ) tiada dalam latihan suara ini; "k" paling hampir.
    voice.config.phoneme_id_map = {**voice.config.phoneme_id_map, "ʔ": voice.config.phoneme_id_map["k"]}


def record(text):
    for written, spoken in SPOKEN.items():
        text = text.replace(written, spoken)
    audio = np.concatenate([chunk.audio_float_array for chunk in voice.synthesize(text, SPEED)])

    loud = np.flatnonzero(np.abs(audio) > 0.02)
    audio = audio[max(0, loud[0] - 220) : loud[-1] + 660]
    audio = audio * min(0.12 / np.sqrt(np.mean(audio**2)), 0.95 / np.abs(audio).max())  # kekuatan sekata
    audio = np.pad(audio, 1300)  # ruang untuk lengah penyahkod MP3

    encoder = lameenc.Encoder()
    encoder.silence()
    encoder.set_bit_rate(24)
    encoder.set_in_sample_rate(voice.config.sample_rate)
    encoder.set_channels(1)
    encoder.set_quality(2)
    data = encoder.encode((audio * 32767).astype(np.int16).tobytes()) + encoder.flush()
    return bytes(data), len(audio) / voice.config.sample_rate


def main():
    phrases = json.loads((ROOT / "resources/suara/frasa.json").read_text(encoding="utf-8"))
    jobs = [("ayat", name, f"{name}.") for name in phrases["ayat"]]
    jobs += [("kata", name, f"{name}.") for name in phrases["kata"]]
    jobs += [("sambung", name, f"{name},") for name in phrases["kata"]]  # nada belum habis

    with Pool(WORKERS, load, (sys.argv[1],)) as pool:
        clips = pool.map(record, [text for *_, text in jobs], chunksize=8)

    index, pack, seconds = {"ayat": {}, "kata": {}, "sambung": {}}, bytearray(), 0
    for (group, name, _), (data, length) in zip(jobs, clips):
        index[group][name] = [len(pack), len(data)]
        pack += data
        seconds += length

    (ROOT / "public/audio/suara.mp3").write_bytes(pack)
    (ROOT / "resources/js/suara.json").write_text(json.dumps(index, separators=(",", ":")), encoding="utf-8")
    print(f"{len(jobs)} klip, {seconds:.0f} saat, {len(pack) / 1e6:.1f} MB")


if __name__ == "__main__":
    main()
