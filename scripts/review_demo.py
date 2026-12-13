"""Score representative frames and speech locally. Only numeric scores leave this process."""
import json
import subprocess
import sys
from pathlib import Path
from statistics import median

root = Path(__file__).resolve().parents[1] / "storage" / "app"
sys.path.insert(0, str(root / "review-python"))
import cv2
import numpy as np
import onnxruntime as ort

models = root / "demo-video-tools"
cv2.setNumThreads(2)
options = ort.SessionOptions()
options.intra_op_num_threads = 2
speech = ort.InferenceSession(str(models / "sig_bak_ovr.onnx"), options, providers=["CPUExecutionProvider"])
picture = cv2.quality.QualityBRISQUE_create(
    str(models / "brisque_model_live.yml"), str(models / "brisque_range_live.yml")
)
ffmpeg, path, length, video, audio = sys.argv[1:]
duration = float(length)
if not 0 < duration < float("inf"):
    raise ValueError("Invalid duration")


def sample(start, stream, *args):
    return subprocess.check_output([
        ffmpeg, "-nostdin", "-v", "error", "-protocol_whitelist", "file",
        "-f", "mov", "-enable_drefs", "0", "-ss", str(start), "-i", path,
        "-map", "0:" + stream, *args, "pipe:1",
    ], timeout=8)


frames, voices = [], []
for fraction in (0.15, 0.5, 0.85):
    time = duration * fraction
    raw = sample(time, video, "-frames:v", "1", "-vf",
                 "scale=640:480:force_original_aspect_ratio=decrease,pad=640:480:(ow-iw)/2:(oh-ih)/2:color=black",
                 "-pix_fmt", "gray", "-f", "rawvideo")
    frame = np.frombuffer(raw, dtype=np.uint8).reshape(480, 640)
    frames.append(float(picture.compute(frame)[0]))
    if duration <= 9.01 and voices:
        continue
    start = max(0, min(time - 4.505, duration - 9.01))
    pcm = sample(start, audio, "-t", "9.01", "-ac", "1", "-ar", "16000", "-f", "f32le")
    samples = np.frombuffer(pcm, dtype="<f4")
    if samples.size < min(duration, 9.01) * 16000 * 0.8:
        raise ValueError("Incomplete audio sample")
    window = np.resize(samples, (1, 144160))
    result = speech.run(None, {speech.get_inputs()[0].name: window})[0]
    voices.append(float(result[0, 2]))

if not np.isfinite(frames + voices).all():
    raise ValueError("Invalid model scores")
print(json.dumps({"picture": median(frames), "speech": median(voices)}))
