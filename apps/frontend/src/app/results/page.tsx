"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import Link from "next/link";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface ChildResultSummary {
  id: number;
  name: string;
  age: number;
  age_group: string;
  badges_count: number;
}

interface ChildKpis {
  stories_read: number;
  quizzes_completed: number;
  average_score: number;
  earned_badges: number;
}

interface ChildActivityRecord {
  story_id: number;
  story_title: string;
  level_name: string;
  outcome_name: string;
  indicator_name: string;
  reading_status: string;
  attempts_count: number;
  highest_score_percentage: number | null;
  last_activity_at: string | null;
}

interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

interface ChildResultsPayload {
  child: ChildResultSummary;
  kpis: ChildKpis;
  records: ChildActivityRecord[];
  meta?: PaginationMeta;
}

function statusLabel(status: string): string {
  if (status === "completed") return "مكتملة";
  if (status === "in_progress" || status === "started") return "قيد القراءة";
  return status;
}

export default function ChildResultsPage() {
  const [data, setData] = useState<ChildResultsPayload | null>(null);
  const [levelFilter, setLevelFilter] = useState("");
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const requestSeqRef = useRef(0);

  const loadResults = useCallback(async (level: string, targetPage = 1) => {
    const seq = ++requestSeqRef.current;
    setLoading(true);
    setErrorBanner(null);
    try {
      const params = new URLSearchParams();
      if (level.trim()) params.set("level", level.trim());
      if (targetPage > 1) params.set("page", String(targetPage));
      const qs = params.toString() ? `?${params.toString()}` : "";
      const { status, body } = await apiRequest<ChildResultsPayload>(`/results/child${qs}`);
      if (seq !== requestSeqRef.current) return;
      if (status === 200 && body.success && body.data) {
        setData(body.data);
      } else {
        setData(null);
        setErrorBanner(body.message || "تعذر تحميل نتائج الطفل.");
      }
    } catch {
      if (seq !== requestSeqRef.current) return;
      setData(null);
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      if (seq === requestSeqRef.current) {
        setLoading(false);
      }
    }
  }, []);

  useEffect(() => {
    loadResults("", 1);
    const handleChildSwitch = () => {
      setPage(1);
      setLevelFilter("");
      loadResults("", 1);
    };
    window.addEventListener("madarik:child-switched", handleChildSwitch);
    return () => {
      window.removeEventListener("madarik:child-switched", handleChildSwitch);
    };
  }, [loadResults]);

  async function handleExportExcel() {
    setExporting(true);
    setErrorBanner(null);
    try {
      const apiBase = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";
      const token = typeof window !== "undefined" ? localStorage.getItem("madarik_token") : null;
      const activeChildId = typeof window !== "undefined" ? localStorage.getItem("madarik_active_child_id") : null;
      const headers: Record<string, string> = {};
      if (token) headers.Authorization = `Bearer ${token}`;
      if (activeChildId) headers["X-Active-Child-Id"] = activeChildId;

      const params = new URLSearchParams();
      if (levelFilter.trim()) params.set("level", levelFilter.trim());
      const qs = params.toString() ? `?${params.toString()}` : "";

      const res = await fetch(`${apiBase}/results/child/export${qs}`, { headers });
      if (res.status === 401) {
        if (typeof window !== "undefined") {
          localStorage.removeItem("madarik_token");
          window.location.href = "/login";
        }
        return;
      }
      if (!res.ok) {
        let msg = "تعذر تصدير ملف Excel.";
        try {
          const json = await res.json();
          if (json?.message) msg = json.message;
        } catch {
          // ignore parse errors
        }
        setErrorBanner(msg);
        return;
      }

      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `child-results-${data?.child?.id ?? "report"}.xlsx`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم أثناء تصدير الملف.");
    } finally {
      setExporting(false);
    }
  }

  return (
    <div dir="rtl" lang="ar" className="min-h-screen bg-surface-bg flex flex-col">
      <PortalTopbar badgesCount={data?.kpis.earned_badges} />
      <main className="flex-1 max-w-5xl mx-auto w-full p-6 space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">
              نتائج الطفل {data?.child ? `— ${data.child.name}` : ""}
            </h1>
            <p className="text-sm text-text-secondary">
              متابعة القراءة، اختبارات الفهم القرائي، والأوسمة المكتسبة للطفل النشط.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-3">
            <button
              type="button"
              disabled={exporting || loading || !data}
              onClick={handleExportExcel}
              className="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold disabled:opacity-50 hover:opacity-90"
            >
              {exporting ? "جارٍ التصدير..." : "تصدير Excel (.xlsx)"}
            </button>
            <Link
              href="/results/children"
              className="px-4 py-2 rounded-lg border border-border-default bg-surface-card text-sm font-bold hover:bg-surface-subtle"
            >
              نتائج جميع الأطفال
            </Link>
            <Link
              href="/attempts"
              className="px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold hover:opacity-90"
            >
              سجل المحاولات
            </Link>
          </div>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-4 rounded-xl flex items-center justify-between gap-3 text-sm">
            <span>{errorBanner}</span>
            <button
              type="button"
              onClick={() => loadResults(levelFilter, page)}
              className="px-3 py-1 rounded-lg bg-white border border-red-300 font-bold text-xs"
            >
              إعادة المحاولة
            </button>
          </div>
        )}

        {loading ? (
          <div className="space-y-4">
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
              {[1, 2, 3, 4].map((i) => (
                <div key={i} className="bg-surface-card border border-border-default rounded-xl h-28 animate-pulse" />
              ))}
            </div>
            <div className="bg-surface-card border border-border-default rounded-xl h-64 animate-pulse" />
          </div>
        ) : !data ? null : (
          <>
            <section aria-label="مؤشرات الأداء" className="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div className="bg-surface-card border border-border-default rounded-xl p-4 space-y-1">
                <div className="text-xs text-text-secondary">القصص المقروءة</div>
                <div className="font-heading font-bold text-2xl text-primary">{data.kpis.stories_read}</div>
              </div>
              <div className="bg-surface-card border border-border-default rounded-xl p-4 space-y-1">
                <div className="text-xs text-text-secondary">الاختبارات المكتملة</div>
                <div className="font-heading font-bold text-2xl text-secondary">{data.kpis.quizzes_completed}</div>
              </div>
              <div className="bg-surface-card border border-border-default rounded-xl p-4 space-y-1">
                <div className="text-xs text-text-secondary">متوسط الدرجات</div>
                <div className="font-heading font-bold text-2xl text-status-success">{data.kpis.average_score}%</div>
              </div>
              <div className="bg-surface-card border border-border-default rounded-xl p-4 space-y-1">
                <div className="text-xs text-text-secondary">الأوسمة المكتسبة</div>
                <div className="font-heading font-bold text-2xl text-amber-600">🏅 {data.kpis.earned_badges}</div>
              </div>
            </section>

            <section className="bg-surface-card border border-border-default rounded-xl p-5 space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-heading font-bold text-lg">سجل القراءة والاختبارات</h2>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    setPage(1);
                    loadResults(levelFilter, 1);
                  }}
                  className="flex items-center gap-2"
                >
                  <input
                    type="text"
                    value={levelFilter}
                    onChange={(e) => setLevelFilter(e.target.value)}
                    placeholder="تصفية حسب المستوى..."
                    aria-label="تصفية حسب المستوى"
                    className="border border-border-default rounded-lg px-3 py-1.5 text-sm bg-surface-subtle"
                  />
                  <button
                    type="submit"
                    className="px-3 py-1.5 rounded-lg bg-primary text-white text-sm font-bold"
                  >
                    تصفية
                  </button>
                </form>
              </div>

              {data.records.length === 0 ? (
                <div className="py-10 text-center space-y-3 text-text-secondary">
                  <p>لا توجد أنشطة قراءة أو اختبارات مسجلة لهذا الطفل بعد.</p>
                  <Link
                    href="/stories"
                    className="inline-block px-4 py-2 rounded-lg bg-secondary text-white text-sm font-bold"
                  >
                    تصفح مكتبة القصص
                  </Link>
                </div>
              ) : (
                <div className="overflow-x-auto">
                  <table className="w-full text-sm text-right">
                    <thead className="border-b border-border-default text-text-secondary">
                      <tr>
                        <th className="py-2 px-3">القصة</th>
                        <th className="py-2 px-3">المستوى</th>
                        <th className="py-2 px-3">حالة القراءة</th>
                        <th className="py-2 px-3">أعلى نتيجة</th>
                        <th className="py-2 px-3">تاريخ آخر نشاط</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-border-default">
                      {data.records.map((rec, idx) => (
                        <tr key={`${rec.story_id}-${rec.last_activity_at ?? idx}`}>
                          <td className="py-3 px-3 font-bold">
                            <Link href={`/stories/${rec.story_id}`} className="text-primary hover:underline">
                              {rec.story_title}
                            </Link>
                          </td>
                          <td className="py-3 px-3">{rec.level_name || "—"}</td>
                          <td className="py-3 px-3">{statusLabel(rec.reading_status)}</td>
                          <td className="py-3 px-3">
                            {rec.highest_score_percentage !== null ? `${rec.highest_score_percentage}%` : "لم يُحل"}
                          </td>
                          <td className="py-3 px-3 text-text-secondary">
                            {rec.last_activity_at
                              ? new Date(rec.last_activity_at).toLocaleDateString("ar-EG")
                              : "—"}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}

              {data.meta && data.meta.last_page > 1 && (
                <div className="flex items-center justify-between pt-3 border-t border-border-default text-sm">
                  <span className="text-text-secondary">
                    صفحة {data.meta.current_page} من {data.meta.last_page}
                  </span>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      disabled={data.meta.current_page <= 1}
                      onClick={() => {
                        const prev = page - 1;
                        setPage(prev);
                        loadResults(levelFilter, prev);
                      }}
                      className="px-3 py-1 rounded-lg border border-border-default disabled:opacity-50"
                    >
                      السابق
                    </button>
                    <button
                      type="button"
                      disabled={data.meta.current_page >= data.meta.last_page}
                      onClick={() => {
                        const next = page + 1;
                        setPage(next);
                        loadResults(levelFilter, next);
                      }}
                      className="px-3 py-1 rounded-lg border border-border-default disabled:opacity-50"
                    >
                      التالي
                    </button>
                  </div>
                </div>
              )}
            </section>
          </>
        )}
      </main>
    </div>
  );
}
