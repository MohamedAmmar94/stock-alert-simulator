# Builds results/<stage>/REPORT.md and BENCHMARKS.md from K6 and docker stats output.
import re, sys
from pathlib import Path

TESTS = ["single", "heavy", "hot", "concurrent", "rate-50", "rate-100", "rate-200"]

def read(p):
    b = p.read_bytes()
    return b.decode("utf-16" if b[:2] in (b"\xff\xfe", b"\xfe\xff") else "utf-8-sig", errors="replace")

def ms(v):
    m = re.fullmatch(r"(?:(\d+)m(?!s))?([\d.]+)(µs|ms|s)", v)
    if not m: return None
    return int(m[1] or 0) * 60000 + float(m[2]) * {"µs": .001, "ms": 1, "s": 1000}[m[3]]

def fmt(v):
    if v is None: return "-"
    return f"{v/1000:.2f}s" if v >= 1000 else f"{v:.0f}ms"

def parse(folder, name):
    f = folder / f"{name}.txt"
    if not f.exists(): return None
    t, r = read(f), {}
    for key, metric in (("http", "http_req_duration"), ("proc", "processing_ms"), ("wait", "wait_ms"), ("e2e", "total_ms")):
        line = re.search(rf"^\s*{metric}\.*:\s*(avg=.*)$", t, re.M)
        vals = dict(re.findall(r"(avg|med|max|p\(95\)|p\(99\))=(\S+)", line[1])) if line else {}
        for k, v in vals.items(): r[f"{key}_{k}"] = ms(v)
    for key, pat in (("reqs", r"http_reqs\.*:\s*(\d+)"), ("fail", r"http_req_failed\.*:\s*([\d.]+)%"),
                     ("matched", r"matched_total\.*:\s*(\d+)"), ("dropped", r"dropped_iterations\.*:\s*(\d+)"),
                     ("secs", r"running \((\S+?)\), [^\n]*complete(?![\s\S]*running \()")):
        m = re.search(pat, t)
        r[key] = m[1] if m else "0"
    secs = ms(r["secs"].replace("m", "m", 1)) or 0
    r["ok_rps"] = int(r["reqs"]) * (1 - float(r["fail"]) / 100) / (secs / 1000) if secs else 0
    done = re.search(r"done_rps\.*:\s*([\d.]+)", t)
    if done:  # queued stage: throughput = jobs finished, not requests accepted
        r["ok_rps"] = float(done[1])
    else:  # synchronous stage: the user gets the answer after the commit
        for k in ("med", "p(95)", "p(99)"):
            if f"http_{k}" in r: r[f"e2e_{k}"] = r[f"http_{k}"]
    s = folder / f"{name}.stats.txt"
    if s.exists():
        for cont, key in (("stock_app", "app"), ("stock_mysql", "db")):
            rows = re.findall(rf"{cont} cpu=([\d.]+)% mem=([\d.]+)(MiB|GiB)", read(s))
            if rows:
                r[f"{key}_cpu"] = max(float(c) for c, _, _ in rows)
                r[f"{key}_mem"] = max(float(v) * (1024 if u == "GiB" else 1) for _, v, u in rows)
    return r

def table(rows, first):
    head = [first, "requests", "ناجح/ث", "فشل %", "dropped", "إشعارات", "http med", "http p95", "http p99", "proc med", "proc p95", "App CPU", "MySQL CPU", "App MB", "MySQL MB"]
    out = ["| " + " | ".join(head) + " |", "|" + "---|" * len(head)]
    for label, r in rows:
        num = lambda k: f"{r[k]:.0f}" if k in r else "-"
        out.append("| " + " | ".join([label, r["reqs"], f"{r['ok_rps']:.1f}", r["fail"], r["dropped"], r["matched"],
            fmt(r.get("http_med")), fmt(r.get("http_p(95)")), fmt(r.get("http_p(99)")),
            fmt(r.get("proc_med")), fmt(r.get("proc_p(95)")),
            num("app_cpu"), num("db_cpu"), num("app_mem"), num("db_mem")]) + " |")
    return "\n".join(out)

stages = sorted((p for p in Path("results").glob("stage-*") if p.is_dir()), key=lambda p: (int(re.search(r"\d+", p.name)[0]), p.name))
data = {s.name: {t: parse(s, t) for t in TESTS} for s in stages}

for s in stages:
    notes = s / "notes.md"
    body = [f"# {s.name}", "", table([(t, r) for t, r in data[s.name].items() if r], "test")]
    if notes.exists(): body += ["", read(notes)]
    (s / "REPORT.md").write_text("\n".join(body) + "\n", encoding="utf-8")

doc = ["# Benchmarks", "", "الملف ده بيتولد بـ `report.py`، فمتعدلوش بإيدك. التحليل في `results/<stage>/notes.md`."]
for t in TESTS:
    rows = [(name, d[t]) for name, d in data.items() if d[t]]
    if rows: doc += ["", f"## {t}", "", table(rows, "stage")]
Path("BENCHMARKS.md").write_text("\n".join(doc) + "\n", encoding="utf-8")
print("ok:", ", ".join(data))

# Summary of all stages inside readme.md, between two markers
START, END = "<!-- bench:start -->", "<!-- bench:end -->"
summary = [START, "## ملخص النتائج (بيتولد بـ report.py)"]
for title, key, show in (
    ("وصول الإشعار من أول استقبال السعر (p95)", "e2e_p(95)", fmt),
    ("الانتظار في الطابور (p95)", "wait_p(95)", fmt),
    ("زمن السيرفس (proc median)", "proc_med", fmt),
    ("زمن المستخدم (http p95)", "http_p(95)", fmt),
    ("requests ناجحة في الثانية", "ok_rps", lambda v: f"{v:.1f}"),
    ("نسبة الفشل %", "fail", str),
):
    summary += ["", f"### {title}", "", "| stage | " + " | ".join(TESTS) + " |", "|" + "---|" * (len(TESTS) + 1)]
    for name, d in data.items():
        summary.append(f"| {name} | " + " | ".join(show(d[t][key]) if d[t] and key in d[t] else "-" for t in TESTS) + " |")
summary.append(END)

readme = Path("readme.md")
text = readme.read_text(encoding="utf-8") if readme.exists() else ""
block = "\n".join(summary)
if START in text and END in text:
    text = text.split(START)[0] + block + text.split(END)[1]
else:
    text = text.rstrip() + "\n\n" + block + "\n"
readme.write_text(text, encoding="utf-8")
print("readme.md updated")
