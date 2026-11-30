"""
One-command deployer for Q.U.B.I.T. Bangla 3B on Hugging Face (100% Free 24/7).

Usage:
    pip install huggingface_hub
    python "G:\\laragon\\www\\AI MODEL\\ml\\hf-space\\upload_to_hf.py"
"""
import os
import sys
from pathlib import Path
from getpass import getpass

try:
    from huggingface_hub import HfApi
except ImportError:
    print("Please install huggingface_hub first:  pip install huggingface_hub")
    sys.exit(1)

GGUF_PATH = Path(os.environ.get("GGUF_PATH", r"L:\Qwen2.5-3B-Instruct.Q4_K_M.gguf"))
SPACE_DIR = Path(__file__).resolve().parent


def main() -> None:
    print("=" * 62)
    print("  Q.U.B.I.T. BANGLA-3B -> HUGGING FACE FREE 24/7 DEPLOYER")
    print("=" * 62)

    if not GGUF_PATH.exists():
        print(f"ERROR: GGUF model not found at: {GGUF_PATH}")
        sys.exit(1)

    token = os.environ.get("HF_TOKEN") or getpass("Paste your Hugging Face WRITE token (hf_...): ").strip()
    if not token.startswith("hf_"):
        print("ERROR: Token should start with 'hf_'. Get one from https://huggingface.co/settings/tokens (Write role).")
        sys.exit(1)

    api = HfApi(token=token)
    user_info = api.whoami()
    username = user_info["name"]
    print(f"Logged in as: {username}")

    model_repo = f"{username}/qubit-bangla-3b-gguf"
    space_repo = f"{username}/qubit-bangla-api"

    print(f"\n[1/3] Creating model repo & uploading {GGUF_PATH.name} (1.93 GB)...")
    api.create_repo(repo_id=model_repo, repo_type="model", exist_ok=True, private=False)
    api.upload_file(
        path_or_fileobj=str(GGUF_PATH),
        path_in_repo=GGUF_PATH.name,
        repo_id=model_repo,
        repo_type="model",
    )
    print(f"Model uploaded -> https://huggingface.co/{model_repo}")

    print(f"\n[2/3] Creating free 24/7 Docker Space: {space_repo} ...")
    api.create_repo(
        repo_id=space_repo,
        repo_type="space",
        space_sdk="docker",
        exist_ok=True,
        private=False,
    )
    api.add_space_variable(repo_id=space_repo, key="HF_MODEL_REPO", value=model_repo)
    api.add_space_variable(repo_id=space_repo, key="HF_MODEL_FILE", value=GGUF_PATH.name)

    for fname in ("README.md", "requirements.txt", "Dockerfile", "app.py"):
        api.upload_file(
            path_or_fileobj=str(SPACE_DIR / fname),
            path_in_repo=fname,
            repo_id=space_repo,
            repo_type="space",
        )

    space_url = f"https://{username.lower()}-qubit-bangla-api.hf.space"
    print("\n[3/3] DONE! Hugging Face is building your 24/7 API Space (~2-3 minutes).")
    print("=" * 62)
    print(f"  Check build status : https://huggingface.co/spaces/{space_repo}")
    print(f"  Your 24/7 API URL  : {space_url}")
    print("=" * 62)
    print("Paste your 24/7 API URL into Q.U.B.I.T. -> SYSTEM CONFIG -> LOCAL OLLAMA URL")
    print("and choose: LOCAL: QUBIT-BANGLA-3B (Your Trained Offline Model)")


if __name__ == "__main__":
    main()
