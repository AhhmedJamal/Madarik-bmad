"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface ChildOverviewCard {
  id: number;
  name: string;
  age: number;
  age_group: string;
  is_active: boolean;
  stories_read: number;
  quizzes_completed: number;
  average_score: number;
  badges_count: number;
  last_activity_at: string | null;
}

interface AllChildrenPayload {
  children: ChildOverviewCard[];
}

export default function AllChildrenResultsPage() {
  const router = useRouter();
  const [children, setChildren] = useState<ChildOverviewCard[]>([]);
  const [loading, setLoading] = useState(true);
  const [switchingId, setSwitchingId] = useState<number | null>(null);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const { status, body } = await apiRequest<AllChildrenPayload>("/results/children");
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setChildren(Array.isArray(body.data.children) ? body.data.children : []);
        } else {
          setErrorBanner(body.message || "تعذر تحميل نتائج الأطفال.");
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
  }, []);

  async function handleInspectChild(childId: number) {
    setSwitchingId(childId);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest(`/children/${childId}/switch`, {
        method: "POST",
      });
      if (status === 200 && body.success) {
        localStorage.setItem("madarik_active_child_id", String(childId));
        window.dispatchEvent(new CustomEvent("madarik:child-switched", { detail: String(childId) }));
        router.push("/results");
      } else {
        setErrorBanner(body.message || "تعذر تحديد الطفل النشط.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setSwitchingId(null);
    }
  }

  return (
    <div dir="rtl" lang="ar" className="min-h-screen bg-surface-bg flex flex-col">
      <PortalTopbar />
      <main className="flex-1 max-w-5xl mx-auto w-full p-6 space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">تقارير ونتائج جميع الأطفال</h1>
            <p className="text-sm text-text-secondary">
              مرتبة حسب آخر نشاط قرائي أو اختباري لكل طفل.
            </p>
          </div>
          <Link
            href="/children"
            className="px-4 py-2 rounded-lg border border-border-default bg-surface-card text-sm font-bold hover:bg-surface-subtle"
          >
            إدارة حسابات الأطفال
          </Link>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {[1, 2].map((i) => (
              <div key={i} className="bg-surface-card border border-border-default rounded-xl h-48 animate-pulse" />
            ))}
          </div>
        ) : children.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center space-y-3">
            <p className="text-text-secondary">لم تقم بإضافة أطفال بعد.</p>
            <Link
              href="/children/new"
              className="inline-block px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold"
            >
              إضافة طفل جديد
            </Link>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {children.map((child) => (
              <article
                key={child.id}
                className="bg-surface-card border border-border-default rounded-xl p-5 space-y-4 flex flex-col justify-between"
              >
                <div className="space-y-3">
                  <div className="flex items-center justify-between gap-2">
                    <div>
                      <h2 className="font-heading font-bold text-lg text-primary">{child.name}</h2>
                      <p className="text-xs text-text-secondary">
                        {child.age} سنوات · الفئة {child.age_group}
                      </p>
                    </div>
                    <div className="flex items-center gap-2">
                      {!child.is_active && (
                        <span className="text-xs font-bold px-2 py-0.5 rounded-full bg-gray-200 text-gray-700">
                          معطّل
                        </span>
                      )}
                      <span className="text-xs font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-900">
                        🏅 {child.badges_count} أوسمة
                      </span>
                    </div>
                  </div>

                  <div className="grid grid-cols-3 gap-2 text-center bg-surface-subtle rounded-lg p-3">
                    <div>
                      <div className="text-[11px] text-text-secondary">القصص</div>
                      <div className="font-bold text-base">{child.stories_read}</div>
                    </div>
                    <div>
                      <div className="text-[11px] text-text-secondary">الاختبارات</div>
                      <div className="font-bold text-base">{child.quizzes_completed}</div>
                    </div>
                    <div>
                      <div className="text-[11px] text-text-secondary">المتوسط</div>
                      <div className="font-bold text-base text-status-success">{child.average_score}%</div>
                    </div>
                  </div>

                  <div className="text-xs text-text-secondary">
                    آخر نشاط:{" "}
                    {child.last_activity_at
                      ? new Date(child.last_activity_at).toLocaleDateString("ar-EG")
                      : "لا يوجد نشاط بعد"}
                  </div>
                </div>

                <button
                  type="button"
                  disabled={!child.is_active || switchingId !== null}
                  onClick={() => handleInspectChild(child.id)}
                  className="w-full py-2 rounded-lg bg-primary text-white text-sm font-bold disabled:opacity-50 hover:opacity-90"
                >
                  {switchingId === child.id ? "جارٍ الفتح..." : "عرض التفاصيل"}
                </button>
              </article>
            ))}
          </div>
        )}
      </main>
    </div>
  );
}
