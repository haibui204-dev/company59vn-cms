import time
import requests
import json
import statistics

BASE_URL = "http://127.0.0.1:8000"

print("================================================================")
print("PRODUCTION PERFORMANCE AUDIT & BENCHMARKING (WITH HTTP KEEP-ALIVE)")
print("================================================================\n")

endpoints_to_benchmark = [
    ("Homepage (SSR HTML)", "/"),
    ("Projects Listing (SSR HTML)", "/cong-trinh"),
    ("Project Detail (SSR HTML)", "/cong-trinh/2"),
    ("News Listing (SSR HTML)", "/tin-tuc"),
    ("XML Sitemap (Dynamic XML)", "/sitemap.xml"),
    ("API v1 Health", "/api/v1/health"),
    ("API v1 Public Config", "/api/v1/config"),
    ("API v1 Projects Listing", "/api/v1/projects"),
    ("API v1 News Listing", "/api/v1/news"),
    ("API v1 Careers Listing", "/api/v1/careers"),
]

benchmark_results = []
session = requests.Session()

for name, path in endpoints_to_benchmark:
    url = f"{BASE_URL}{path}"
    timings = []
    
    # 5 sample iterations
    for _ in range(5):
        t0 = time.perf_counter()
        try:
            r = session.get(url, timeout=5)
            t1 = time.perf_counter()
            if r.status_code == 200:
                timings.append((t1 - t0) * 1000)
        except Exception as e:
            pass

    if timings:
        mean_time = statistics.mean(timings)
        p50 = statistics.median(timings)
        p95 = max(timings)
        payload_size_kb = len(r.content) / 1024

        benchmark_results.append({
            "name": name,
            "path": path,
            "mean_ms": round(mean_time, 2),
            "p50_ms": round(p50, 2),
            "p95_ms": round(p95, 2),
            "payload_kb": round(payload_size_kb, 2),
            "status_code": r.status_code
        })
        print(f"%-30s | Mean: %6.2f ms | P50: %6.2f ms | P95: %6.2f ms | Size: %6.2f KB" % 
              (name, mean_time, p50, p95, payload_size_kb), flush=True)

# Save benchmark results
with open("d:/Web 59/.tmp/performance_benchmark.json", "w", encoding="utf-8") as f:
    json.dump(benchmark_results, f, ensure_ascii=False, indent=2)

print("\nBenchmark completed and saved to .tmp/performance_benchmark.json", flush=True)
