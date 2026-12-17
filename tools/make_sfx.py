"""게임 효과음(WAV) 생성기.
실행: python tools/make_sfx.py  →  assets/audio/sfx/*.wav 를 다시 만듭니다.
마음에 드는 소리 파일이 있으면 같은 이름(tap, pop, hit, miss, place, flip, clear, bad, boom, win, lose)의
.wav 로 덮어쓰면 그대로 쓰입니다. (assets/js/games/sfx.js 가 이 이름으로 불러옵니다)
"""
import os
import wave
import numpy as np

SR = 22050
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'assets', 'audio', 'sfx')
rng = np.random.default_rng(7)


def t_(dur):
    return np.arange(int(SR * dur)) / SR


def env(n, attack=0.004, decay=0.1):
    """빠른 어택 + 지수 감쇠"""
    t = np.arange(n) / SR
    e = np.exp(-t / decay)
    a = int(SR * attack)
    if a > 0:
        e[:a] *= np.linspace(0, 1, a)
    return e


def sweep(f0, f1, dur, decay):
    """주파수가 f0→f1 로 미끄러지는 사인파"""
    t = t_(dur)
    f = f0 * (f1 / f0) ** (t / dur)
    ph = 2 * np.pi * np.cumsum(f) / SR
    return np.sin(ph) * env(len(t), 0.003, decay)


def bell(freq, dur, decay, amp=1.0):
    """종소리: 배음 비율이 어긋난 부분음을 겹침"""
    t = t_(dur)
    out = np.zeros_like(t)
    for ratio, a, d in [(1, 1.0, 1.0), (2.0, 0.45, 0.7), (2.76, 0.25, 0.5), (5.4, 0.1, 0.3)]:
        out += a * np.sin(2 * np.pi * freq * ratio * t) * np.exp(-t / (decay * d))
    a = int(SR * 0.003)
    out[:a] *= np.linspace(0, 1, a)
    return out * amp


def noise_band(dur, lo, hi, decay, attack=0.004):
    """대역 통과 잡음(스펙트럼 방식)"""
    n = int(SR * dur)
    x = rng.standard_normal(n)
    X = np.fft.rfft(x)
    f = np.fft.rfftfreq(n, 1 / SR)
    X[(f < lo) | (f > hi)] = 0
    y = np.fft.irfft(X, n)
    y /= np.max(np.abs(y)) + 1e-9
    return y * env(n, attack, decay)


def place_at(buf, snd, at):
    i = int(SR * at)
    end = min(len(buf), i + len(snd))
    buf[i:end] += snd[: end - i]


def reverb(x, mix=0.18):
    """아주 가벼운 잔향"""
    out = x.copy()
    for d, g in [(0.029, 0.35), (0.041, 0.28), (0.057, 0.2), (0.083, 0.14)]:
        k = int(SR * d)
        out[k:] += x[:-k] * g
    return x * (1 - mix) + out * mix * 1.6


def finish(x, peak=0.62, fade=0.03):
    x = np.tanh(x * 1.05)
    x = x / (np.max(np.abs(x)) + 1e-9) * peak
    k = int(SR * fade)
    x[-k:] *= np.linspace(1, 0, k)
    return x


def save(name, x):
    os.makedirs(OUT, exist_ok=True)
    data = (np.clip(x, -1, 1) * 32767).astype('<i2')
    with wave.open(os.path.join(OUT, name + '.wav'), 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(SR)
        w.writeframes(data.tobytes())


def buf(dur):
    return np.zeros(int(SR * dur))


# ---- 소리 정의 ------------------------------------------------------------
def tap():  # 가벼운 나무 두드림
    b = buf(0.12)
    place_at(b, sweep(900, 600, 0.1, 0.022) * 0.9, 0)
    place_at(b, noise_band(0.02, 2500, 6000, 0.006) * 0.25, 0)
    return finish(b, 0.5)


def pop():  # 방울 "뽁"
    b = buf(0.22)
    place_at(b, sweep(380, 980, 0.16, 0.05) * 1.0, 0)
    place_at(b, sweep(760, 1960, 0.16, 0.03) * 0.25, 0)
    return finish(reverb(b, 0.1), 0.6)


def hit():  # 통쾌한 "퍽" + 짧은 반짝임
    b = buf(0.3)
    place_at(b, sweep(240, 70, 0.18, 0.05) * 1.1, 0)
    place_at(b, noise_band(0.05, 1200, 5000, 0.012) * 0.55, 0)
    place_at(b, bell(1318, 0.25, 0.07) * 0.28, 0.03)
    return finish(b, 0.7)


def miss():  # 둔탁한 헛손질
    b = buf(0.18)
    place_at(b, sweep(170, 110, 0.14, 0.04) * 0.8, 0)
    place_at(b, noise_band(0.06, 200, 900, 0.02) * 0.3, 0)
    return finish(b, 0.4)


def place():  # 바둑돌 "딱"
    b = buf(0.18)
    place_at(b, sweep(520, 210, 0.12, 0.028), 0)
    place_at(b, noise_band(0.025, 1500, 5000, 0.007) * 0.45, 0)
    place_at(b, sweep(1040, 420, 0.1, 0.02) * 0.2, 0)
    return finish(reverb(b, 0.08), 0.62)


def flip():  # 카드 넘기는 "슥"
    b = buf(0.16)
    n = noise_band(0.14, 1800, 7000, 0.06, 0.03)
    place_at(b, n * np.linspace(0.4, 1, len(n)) ** 1.5, 0)
    place_at(b, sweep(700, 1100, 0.05, 0.015) * 0.15, 0.03)
    return finish(b, 0.45)


def clear():  # 맑은 두 음 종소리
    b = buf(0.75)
    place_at(b, bell(1047, 0.6, 0.16), 0)
    place_at(b, bell(1568, 0.6, 0.2), 0.09)
    return finish(reverb(b, 0.2), 0.6, 0.08)


def bad():  # 낮은 "붕"
    b = buf(0.45)
    place_at(b, sweep(210, 60, 0.4, 0.14) * 1.0, 0)
    place_at(b, sweep(105, 40, 0.4, 0.12) * 0.5, 0)
    place_at(b, noise_band(0.08, 150, 700, 0.03) * 0.3, 0)
    return finish(np.tanh(b * 1.6), 0.6, 0.06)


def boom():  # 쾅
    b = buf(0.9)
    place_at(b, sweep(110, 32, 0.8, 0.22) * 1.1, 0)
    place_at(b, noise_band(0.8, 40, 1400, 0.16, 0.002) * 0.95, 0)
    place_at(b, noise_band(0.15, 1500, 6000, 0.03) * 0.3, 0)
    return finish(reverb(b, 0.12), 0.8, 0.1)


def win():  # 도-미-솔-높은도 아르페지오 종소리
    b = buf(1.6)
    for i, f in enumerate([523.25, 659.25, 783.99, 1046.5]):
        place_at(b, bell(f, 1.0, 0.28), i * 0.11)
    place_at(b, bell(1318.5, 1.1, 0.34) * 0.7, 0.44)
    place_at(b, bell(523.25, 1.2, 0.4) * 0.5, 0.44)
    return finish(reverb(b, 0.25), 0.7, 0.2)


def lose():  # 아쉬운 하강
    b = buf(1.2)
    for i, f in enumerate([392.0, 311.13, 261.63]):
        place_at(b, bell(f, 0.7, 0.2) * 0.9, i * 0.2)
    place_at(b, sweep(130, 90, 0.5, 0.2) * 0.35, 0.4)
    return finish(reverb(b, 0.18), 0.55, 0.15)


if __name__ == '__main__':
    for name, fn in [('tap', tap), ('pop', pop), ('hit', hit), ('miss', miss), ('place', place), ('flip', flip),
                     ('clear', clear), ('bad', bad), ('boom', boom), ('win', win), ('lose', lose)]:
        save(name, fn())
        print('made', name)
