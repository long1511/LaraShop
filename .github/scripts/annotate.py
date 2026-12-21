"""Publish the tail of a log file as GitHub annotations, so failures are readable
from the Checks API (useful when the full log is not accessible)."""
import re
import sys

path, title = sys.argv[1], sys.argv[2]
try:
    text = open(path, encoding="utf-8", errors="replace").read()
except FileNotFoundError:
    sys.exit(0)

text = re.sub(r"\x1b\[[0-9;]*[A-Za-z]", "", text).replace("\r", "")
tail = text[-30000:]
chunks = [tail[i:i + 3000] for i in range(0, len(tail), 3000)][-10:]
for n, chunk in enumerate(chunks, 1):
    body = chunk.replace("%", "%25").replace("\n", "%0A")
    print(f"::error title={title} ({n}/{len(chunks)})::{body}")
