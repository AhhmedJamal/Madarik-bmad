"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface EarnedBadgeItem {
  id: number;
  name: string;
  description: string;
  awarded_at: string | null;
}

interface MilestoneBadgeItem {
  id: number;
  name: string;
  description: string;
  icon_key: string | null;
  required_quizzes_count: number;
  earned: boolean;
}

interface BadgesResponse {
  badges_count: number;
  earned_badges: EarnedBadgeItem[];
  milestones: MilestoneBadgeItem[];
}

export default function BadgesPage() {
  const [data, setData] = useState<BadgesResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const { status, body } = await apiRequest<BadgesResponse>("/badges");
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setData(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل الأوسمة.");
        }
      } catch {
        if (active) setErrorBanner("تعذر الاتصال بالخادم.");
      } finally {
        if (active) setLoading(false);
      }
    }
    load();
    const handleChildSwitch = () => {
      load();
    };
    window.addEventListener("madarik:child-switched", handleChildSwitch);
    return () => {
      active = false;
      window.removeEventListener("madarik:child-switched", handleChildSwitch);
    };
  }, []);

  return (
    <div dir="rtl" lang="ar" className="min-h-screen bg-surface-bg flex flex-col">
      <PortalTopbar badgesCount={data?.badges_count} />
      <main className="flex-1 max-w-4xl mx-auto w-full p-6 space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">الأوسمة والإنجازات</h1>
            <p className="text-sm text-text-secondary">
              اجمع الأوسمة تلقائياً عند إكمال اختبارات الفهم القرائي للقصص.
            </p>
          </div>
          <Link
            href="/stories"
            className="px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold hover:opacity-90"
          >
            استعراض القصص
          </Link>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {[1, 2, 3].map((i) => (
              <div key={i} className="bg-surface-card border border-border-default rounded-xl h-36 animate-pulse" />
            ))}
          </div>
        ) : !data ? null : (
          <div className="space-y-8">
            <section className="space-y-3">
              <h2 className="font-heading font-bold text-lg text-text-primary">
                أوسمتي المكتسبة ({data.badges_count})
              </h2>
              {data.earned_badges.length === 0 ? (
                <div className="bg-surface-card border border-border-default rounded-xl p-8 text-center space-y-3">
                  <p className="text-text-secondary">لم تحصل على أي وسام بعد. ابدأ بقراءة قصة وحل اختبارها!</p>
                  <Link
                    href="/stories"
                    className="inline-block px-4 py-2 rounded-lg bg-secondary text-white text-sm font-bold"
                  >
                    ابدأ القراءة الآن
                  </Link>
                </div>
              ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  {data.earned_badges.map((badge) => (
                    <div
                      key={badge.id}
                      className="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-start gap-3"
                    >
                      <span className="text-2xl" aria-hidden="true">🏅</span>
                      <div className="space-y-1">
                        <div className="font-heading font-bold text-amber-900">{badge.name}</div>
                        <p className="text-sm text-amber-800">{badge.description}</p>
                        {badge.awarded_at && (
                          <div className="text-xs text-amber-700">
                            تاريخ الحصول: {new Date(badge.awarded_at).toLocaleDateString("ar-EG")}
                          </div>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </section>

            <section className="space-y-3">
              <h2 className="font-heading font-bold text-lg text-text-primary">خريطة الأوسمة</h2>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                {data.milestones.map((m) => (
                  <div
                    key={m.id}
                    className={`border rounded-xl p-4 space-y-2 ${
                      m.earned
                        ? "bg-surface-card border-amber-300"
                        : "bg-surface-subtle border-border-default opacity-75"
                    }`}
                  >
                    <div className="flex items-center justify-between">
                      <span className="text-xl" aria-hidden="true">
                        {m.earned ? "🏅" : "🔒"}
                      </span>
                      <span
                        className={`text-xs font-bold px-2 py-0.5 rounded-full ${
                          m.earned
                            ? "bg-amber-100 text-amber-900"
                            : "bg-gray-200 text-gray-700"
                        }`}
                      >
                        {m.earned ? "مكتسب" : `يتطلب ${m.required_quizzes_count} اختبارات`}
                      </span>
                    </div>
                    <div className="font-heading font-bold text-base">{m.name}</div>
                    <p className="text-xs text-text-secondary">{m.description}</p>
                  </div>
                ))}
              </div>
            </section>
          </div>
        )}
      </main>
    </div>
  );
}
