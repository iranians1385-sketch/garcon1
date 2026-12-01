"""Garcon ASR microservice — Persian speech-to-text (Whisper) for the voice benchmark app.

Runs as a local service next to the Laravel app (same pattern as the mobile-ws hub):
nginx proxies https://garcon.pro/asr/ -> 127.0.0.1:8092.

Endpoints:
  GET  /health                -> readiness + loaded model
  POST /v1/transcribe         -> multipart WAV (16k mono PCM16), header X-ASR-Token

Text normalization intentionally stays on-device (PersianTextNormalizer is the
single source of truth); this service returns raw Whisper output.
"""

import os
import secrets
import tempfile
import time

from fastapi import FastAPI, File, Header, HTTPException, UploadFile
from fastapi.responses import JSONResponse

from faster_whisper import WhisperModel

ASR_MODEL = os.environ.get("ASR_MODEL", "small")
ASR_DEVICE = os.environ.get("ASR_DEVICE", "cpu")
ASR_COMPUTE_TYPE = os.environ.get("ASR_COMPUTE_TYPE", "int8")
ASR_TOKEN = os.environ.get("ASR_TOKEN", "")
ASR_PORT = int(os.environ.get("ASR_PORT", "8092"))
ASR_INITIAL_PROMPT = os.environ.get(
    "ASR_INITIAL_PROMPT",
    "دستیار صوتی رستوران. منوی رستوران: پیتزا مخصوص، برگر کلاسیک، چلوکباب، "
    "دوغ محلی، دوغ بطری، نوشابه. دستورهای گارسون: ثبت کن، اضافه کن، حذف کن، "
    "برای میز، تغییر بده، بفرست آشپزخانه.",
)
MAX_UPLOAD_BYTES = int(os.environ.get("ASR_MAX_UPLOAD_BYTES", str(10 * 1024 * 1024)))

app = FastAPI(title="garcon-asr", version="1.0.0")
model: WhisperModel | None = None


def get_model() -> WhisperModel:
    global model
    if model is None:
        model = WhisperModel(ASR_MODEL, device=ASR_DEVICE, compute_type=ASR_COMPUTE_TYPE)
    return model


def require_token(x_asr_token: str | None) -> None:
    if not ASR_TOKEN:
        raise HTTPException(status_code=503, detail="ASR_TOKEN is not configured on the server")
    if not x_asr_token or not secrets.compare_digest(x_asr_token, ASR_TOKEN):
        raise HTTPException(status_code=401, detail="invalid or missing X-ASR-Token")


@app.get("/health")
def health() -> dict:
    return {
        "status": "ok" if model is not None else "warming",
        "model": ASR_MODEL,
        "device": ASR_DEVICE,
        "compute_type": ASR_COMPUTE_TYPE,
    }


@app.post("/v1/transcribe")
async def transcribe(
    audio: UploadFile = File(...),
    x_asr_token: str | None = Header(default=None),
) -> JSONResponse:
    require_token(x_asr_token)

    payload = await audio.read()
    if not payload:
        raise HTTPException(status_code=400, detail="empty audio upload")
    if len(payload) > MAX_UPLOAD_BYTES:
        raise HTTPException(status_code=413, detail="audio upload too large")

    # faster-whisper decodes via PyAV and needs a seekable file on disk,
    # so the upload lands in a temp file instead of being decoded in memory.
    with tempfile.NamedTemporaryFile(suffix=".wav", delete=False) as tmp:
        tmp.write(payload)
        tmp_path = tmp.name
    try:
        started = time.perf_counter()
        segments, info = get_model().transcribe(
            tmp_path,
            language="fa",
            initial_prompt=ASR_INITIAL_PROMPT,
            vad_filter=True,
            beam_size=1,
        )
        text = " ".join(segment.text.strip() for segment in segments).strip()
        processing_ms = int((time.perf_counter() - started) * 1000)
        return JSONResponse(
            {
                "text": text,
                "language": info.language,
                "duration_ms": int(info.duration * 1000),
                "processing_ms": processing_ms,
                "model": ASR_MODEL,
            }
        )
    finally:
        os.unlink(tmp_path)


def main() -> None:
    import uvicorn

    get_model()  # fail fast at boot instead of on the first request
    uvicorn.run(app, host="127.0.0.1", port=ASR_PORT)


if __name__ == "__main__":
    main()
