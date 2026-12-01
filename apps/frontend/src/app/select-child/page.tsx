"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import PortalTopbar, { ChildSummary } from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

export default function SelectChildPage() {
  const router = useRouter();
  const [children, setChildren] = useState<ChildSummary[]>([]);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      try {
        const { status, body } = await apiRequest<ChildSummary[]>("/children");
        if (!active) return;
        if (status === 200 && body.success && Array.isArray(body.data)) {
          setChildren(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل قائمة الأطفال.");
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

  async function handleSelect(child: ChildSummary) {
    if (!child.is_active) return;
    setErrorBanner(null);
    const { status, body } = await apiRequest<ChildSummary>(`/children/${child.id}/switch`, {
      method: "POST",
    });
    if (status === 200 && body.success) {
      localStorage.setItem("madarik_active_child_id", String(child.id));
      router.push("/dashboard");
    } else {
      setErrorBanner(body.message || "تعذر التبديل إلى حساب الطفل.");
    }
  }

  return (
    <>
      <PortalTopbar />
      <main className="flex-1 max-w-4xl mx-auto w-full p-6 space-y-6">
        <h1 className="font-heading font-bold text-2xl text-center text-primary">
          اختر الطفل للمتابعة
        </h1>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="grid sm:grid-cols-3 gap-4 animate-pulse">
            <div className="h-44 bg-surface-card border rounded-xl" />
            <div className="h-44 bg-surface-card border rounded-xl" />
            <div className="h-44 bg-surface-card border rounded-xl" />
          </div>
        ) : children.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center space-y-3">
            <p className="text-text-secondary">لم تقم بإضافة أطفال بعد.</p>
            <Link href="/children/new" className="inline-block bg-primary text-white font-bold px-5 py-2 rounded-lg text-sm">
              + إضافة طفل جديد
            </Link>
          </div>
        ) : (
          <div className="grid sm:grid-cols-3 gap-4">
            {children.map((child) => (
              <div
                key={child.id}
                className={`bg-surface-card border rounded-xl p-5 text-center space-y-3 ${
                  child.is_active ? "border-border-default" : "border-border-default opacity-60"
                }`}
              >
                <div className="w-14 h-14 mx-auto rounded-full bg-primary/10 text-primary font-heading font-bold text-xl flex items-center justify-center">
                  {child.name.slice(0, 1)}
                </div>
                <div className="font-heading font-bold text-lg">{child.name}</div>
                <div className="text-xs text-text-secondary">
                  {child.age} سنوات · الفئة {child.age_group}
                </div>
                {child.is_active ? (
                  <button
                    type="button"
                    onClick={() => handleSelect(child)}
                    className="w-full bg-primary hover:bg-primary-hover text-white font-bold py-2 rounded-lg text-sm"
                  >
                    دخول
                  </button>
                ) : (
                  <span className="inline-block bg-surface-subtle text-text-muted text-xs px-3 py-1 rounded-full">
                    معطل
                  </span>
                )}
              </div>
            ))}

            <Link
              href="/children/new"
              className="bg-surface-subtle border border-dashed border-border-default rounded-xl p-5 flex flex-col items-center justify-center gap-2 text-text-secondary hover:bg-slate-200/60"
            >
              <span className="text-2xl">+</span>
              <span className="text-sm font-bold">إضافة طفل جديد</span>
            </Link>
          </div>
        )}
      </main>
    </>
  );
}
