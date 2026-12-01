"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import PortalTopbar, { ChildSummary } from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

export default function ChildrenManagementPage() {
  const [children, setChildren] = useState<ChildSummary[]>([]);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [pendingDeactivate, setPendingDeactivate] = useState<ChildSummary | null>(null);

  async function loadChildren() {
    setLoading(true);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<ChildSummary[]>("/children");
      if (status === 200 && body.success && Array.isArray(body.data)) {
        setChildren(body.data);
      } else {
        setErrorBanner(body.message || "تعذر تحميل قائمة الأطفال.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadChildren();
  }, []);

  async function toggleChild(child: ChildSummary, nextActive: boolean) {
    setErrorBanner(null);
    const { status, body } = await apiRequest<ChildSummary>(`/children/${child.id}/status`, {
      method: "PATCH",
      body: JSON.stringify({ is_active: nextActive }),
    });
    if (status === 200 && body.success && body.data) {
      setChildren((prev) => prev.map((c) => (c.id === child.id ? body.data! : c)));
      if (!nextActive && localStorage.getItem("madarik_active_child_id") === String(child.id)) {
        localStorage.removeItem("madarik_active_child_id");
      }
    } else {
      setErrorBanner(body.message || "تعذر تحديث حالة الطفل.");
    }
    setPendingDeactivate(null);
  }

  return (
    <>
      <PortalTopbar />
      <main className="flex-1 max-w-5xl mx-auto w-full p-6 space-y-5">
        <div className="flex flex-wrap justify-between items-center gap-3">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">إدارة الأطفال</h1>
            <p className="text-sm text-text-secondary">عدد غير محدود من حسابات الأطفال الفرعية</p>
          </div>
          <Link
            href="/children/new"
            className="bg-primary hover:bg-primary-hover text-white font-bold px-4 py-2 rounded-lg text-sm"
          >
            + إضافة طفل جديد
          </Link>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="grid md:grid-cols-2 gap-4 animate-pulse">
            <div className="h-24 bg-surface-card border rounded-xl" />
            <div className="h-24 bg-surface-card border rounded-xl" />
          </div>
        ) : children.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            لم تقم بإضافة أطفال بعد — اضغط &quot;إضافة طفل جديد&quot;.
          </div>
        ) : (
          <div className="grid md:grid-cols-2 gap-4">
            {children.map((child) => (
              <div
                key={child.id}
                className={`bg-surface-card border border-border-default rounded-xl p-5 flex items-center justify-between gap-3 ${
                  child.is_active ? "" : "opacity-75"
                }`}
              >
                <div>
                  <div className="font-heading font-bold text-lg flex items-center gap-2">
                    <span>{child.name}</span>
                    <span
                      className={`text-xs px-2 py-0.5 rounded-full ${
                        child.is_active
                          ? "bg-status-success/15 text-status-success"
                          : "bg-slate-200 text-text-secondary"
                      }`}
                    >
                      {child.is_active ? "نشط" : "معطل"}
                    </span>
                  </div>
                  <div className="text-xs text-text-secondary mt-1">
                    {child.age} سنوات · الفئة {child.age_group} · 🏅 {child.badges_count}
                  </div>
                </div>

                <div className="flex gap-2">
                  <Link
                    href={`/children/${child.id}/edit`}
                    className="border border-border-default px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-surface-subtle"
                  >
                    تعديل
                  </Link>
                  {child.is_active ? (
                    <button
                      type="button"
                      onClick={() => setPendingDeactivate(child)}
                      className="bg-red-50 text-status-danger border border-red-200 px-3 py-1.5 rounded-lg text-xs font-bold"
                    >
                      تعطيل
                    </button>
                  ) : (
                    <button
                      type="button"
                      onClick={() => toggleChild(child, true)}
                      className="bg-emerald-50 text-status-success border border-emerald-200 px-3 py-1.5 rounded-lg text-xs font-bold"
                    >
                      تفعيل
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}

        {pendingDeactivate && (
          <div
            role="dialog"
            aria-modal="true"
            className="bg-red-50 border-2 border-status-danger rounded-xl p-5 space-y-3"
          >
            <h2 className="font-heading font-bold text-status-danger">
              تأكيد تعطيل حساب الطفل: {pendingDeactivate.name}
            </h2>
            <p className="text-sm text-red-900">
              سيتم تعطيل حساب الطفل ولن يتم حذف أي سجلات قراءة أو اختبارات.
            </p>
            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setPendingDeactivate(null)}
                className="bg-white border border-border-default px-4 py-1.5 rounded-lg text-sm"
              >
                إلغاء
              </button>
              <button
                type="button"
                onClick={() => toggleChild(pendingDeactivate, false)}
                className="bg-status-danger text-white font-bold px-4 py-1.5 rounded-lg text-sm"
              >
                تأكيد التعطيل
              </button>
            </div>
          </div>
        )}
      </main>
    </>
  );
}
