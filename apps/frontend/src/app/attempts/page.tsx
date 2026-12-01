"use client";

import { useEffect, useState } from "react";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface AttemptSummary {
  quiz_id: number;
  story_id: number;
  story_title: string;
  level_name: string;
  outcome_name: string;
  indicator_name: string;
  attempts_count: number;
  last_score: number;
  highest_score: number;
  max_score: number;
  last_attempt_at: string | null;
}

export default function AttemptsHistoryPage() {
  const [items, setItems] = useState<AttemptSummary[]>([]);
  const [levelFilter, setLevelFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const qs = levelFilter ? `?level=${encodeURIComponent(levelFilter)}` : "";
        const { status, body } = await apiRequest<AttemptSummary[]>(`/attempts${qs}`);
        if (!active) return;
        if (status === 200 && body.success && Array.isArray(body.data)) {
          setItems(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل سجل المحاولات.");
        }
      } catch {
        if (active) setErrorBanner("تعذر الاتصال بالخادم.");
      } finally {
        if (active) setLoading(false);
      }
    }
    load();
    return () => {
      active = false;
    };
  }, [levelFilter]);

  return (
    <>
      <PortalTopbar />
      <main className="flex-1 max-w-6xl mx-auto w-full p-6 space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h1 className="font-heading font-bold text-2xl text-primary">سجل المحاولات</h1>
          <select
            aria-label="فلتر المستوى"
            value={levelFilter}
            onChange={(e) => setLevelFilter(e.target.value)}
            className="bg-surface-card border border-border-default rounded-lg px-3 py-1.5 text-sm"
          >
            <option value="">كل المستويات</option>
            <option value="المستوى 1">المستوى 1</option>
            <option value="المستوى 2">المستوى 2</option>
            <option value="المستوى 3">المستوى 3</option>
          </select>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="bg-surface-card border border-border-default rounded-xl h-48 animate-pulse" />
        ) : items.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            لم تقم بحل أي اختبار بعد.
          </div>
        ) : (
          <div className="bg-surface-card border border-border-default rounded-xl overflow-x-auto">
            <table className="w-full text-sm text-right">
              <thead className="bg-surface-subtle text-text-secondary">
                <tr>
                  <th className="p-3">القصة</th>
                  <th className="p-3">المستوى / الناتج / المؤشر</th>
                  <th className="p-3">المحاولات</th>
                  <th className="p-3">آخر نتيجة</th>
                  <th className="p-3">أعلى نتيجة</th>
                  <th className="p-3">القيمة العظمى</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border-default">
                {items.map((item) => (
                  <tr key={item.quiz_id}>
                    <td className="p-3 font-medium">{item.story_title}</td>
                    <td className="p-3 text-xs text-text-muted">
                      {item.level_name} › {item.outcome_name} › {item.indicator_name}
                    </td>
                    <td className="p-3">{item.attempts_count}</td>
                    <td className="p-3">{item.last_score}</td>
                    <td className="p-3 font-bold text-status-success">{item.highest_score}</td>
                    <td className="p-3">{item.max_score}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </main>
    </>
  );
}
