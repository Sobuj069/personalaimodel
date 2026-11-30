import os
import threading
from typing import Any, Dict, List, Optional

from fastapi import FastAPI, HTTPException
from huggingface_hub import hf_hub_download
from llama_cpp import Llama
from pydantic import BaseModel

HF_MODEL_REPO = os.environ.get("HF_MODEL_REPO", "").strip()
HF_MODEL_FILE = os.environ.get("HF_MODEL_FILE", "Qwen2.5-3B-Instruct.Q4_K_M.gguf").strip()
HF_TOKEN = os.environ.get("HF_TOKEN") or None
MODEL_ALIAS = os.environ.get("MODEL_ALIAS", "qubit-bangla")

app = FastAPI(title="Q.U.B.I.T. Bangla 3B API")

_llm: Optional[Llama] = None
_load_error: Optional[str] = None
_lock = threading.Lock()


def load_model() -> None:
    global _llm, _load_error
    if not HF_MODEL_REPO:
        _load_error = "HF_MODEL_REPO Space variable is not set."
        return
    try:
        model_path = hf_hub_download(
            repo_id=HF_MODEL_REPO,
            filename=HF_MODEL_FILE,
            token=HF_TOKEN,
        )
        _llm = Llama(
            model_path=model_path,
            n_ctx=1024,
            n_threads=int(os.environ.get("LLAMA_THREADS", "2")),
            chat_format="chatml",
            verbose=False,
        )
    except Exception as exc:
        _load_error = str(exc)


@app.on_event("startup")
def startup_event() -> None:
    # Load model in background thread so Space health check passes immediately
    threading.Thread(target=load_model, daemon=True).start()


class ChatMessage(BaseModel):
    role: str
    content: str


class ChatRequest(BaseModel):
    model: Optional[str] = MODEL_ALIAS
    messages: List[ChatMessage]
    stream: Optional[bool] = False
    options: Optional[Dict[str, Any]] = None


@app.get("/")
def root() -> Dict[str, Any]:
    return {
        "ok": _llm is not None,
        "status": "ready" if _llm is not None else ("error" if _load_error else "loading_model"),
        "model": MODEL_ALIAS,
        "repo": HF_MODEL_REPO,
        "error": _load_error,
    }


@app.get("/api/tags")
def tags() -> Dict[str, Any]:
    return {
        "models": [
            {"name": f"{MODEL_ALIAS}:latest", "model": MODEL_ALIAS},
        ]
    }


@app.post("/api/chat")
def chat(req: ChatRequest) -> Dict[str, Any]:
    if _load_error:
        raise HTTPException(status_code=500, detail=f"Model load failed: {_load_error}")
    if _llm is None:
        raise HTTPException(status_code=503, detail="Q.U.B.I.T. model is still warming up (wait ~20s and retry).")

    opts = req.options or {}
    temperature = float(opts.get("temperature", 0.65))
    top_p = float(opts.get("top_p", 0.9))
    max_tokens = int(opts.get("num_predict", 160))

    msgs = [{"role": m.role, "content": m.content} for m in req.messages]

    with _lock:
        result = _llm.create_chat_completion(
            messages=msgs,
            temperature=temperature,
            top_p=top_p,
            max_tokens=max_tokens,
        )

    reply = (result["choices"][0]["message"]["content"] or "").strip()
    return {
        "model": req.model or MODEL_ALIAS,
        "message": {
            "role": "assistant",
            "content": reply,
        },
        "done": True,
    }
