"""Install the local review dependencies and verify model downloads."""
import hashlib
from pathlib import Path
import subprocess
import sys
from urllib.request import urlopen

app = Path(__file__).resolve().parents[1] / "storage" / "app"
models = app / "demo-video-tools"
models.mkdir(parents=True, exist_ok=True)
opencv = "https://raw.githubusercontent.com/opencv/opencv_contrib/4.x/modules/quality/samples/"
dnsmos = "https://raw.githubusercontent.com/microsoft/DNS-Challenge/master/DNSMOS/DNSMOS/"
for name, source, digest in [
    ("brisque_model_live.yml", opencv, "4c44c7eec9e5139830c0bb0e4a044c9cd351ba5bbc9e3798beca3243e2782ff4"),
    ("brisque_range_live.yml", opencv, "a18427f4f7ad087524bd0d63389649a3899b51ca6d44a4d5f8d8171f1f914a9c"),
    ("sig_bak_ovr.onnx", dnsmos, "269fbebdb513aa23cddfbb593542ecc540284a91849ac50516870e1ac78f6edd"),
]:
    target = models / name
    if target.exists() and hashlib.sha256(target.read_bytes()).hexdigest() == digest:
        continue
    with urlopen(source + name, timeout=60) as response:
        data = response.read()
    if hashlib.sha256(data).hexdigest() != digest:
        raise ValueError("Unexpected model checksum for " + name)
    target.write_bytes(data)

subprocess.check_call([
    sys.executable, "-m", "pip", "install", "--target", str(app / "review-python"),
    "--only-binary=:all:", "opencv-contrib-python-headless==5.1.0.95",
    "onnxruntime==1.32.0", "numpy==2.5.5",
])
