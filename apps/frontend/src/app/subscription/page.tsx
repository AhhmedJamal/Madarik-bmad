"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { apiRequest } from "@/lib/api-client";

interface SubscriptionPayload {
  status: "active" | "expiring_soon" | "expired" | "lifetime" | "none";
  remaining_days: number;
  can_renew: boolean;
  manual_renewal_only: boolean;
  subscription: {
    id: number;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    package: {
      name: string;
      duration_type: string;
      age_groups: string[];
      price: number;
      currency: string;
    };
  } | null;
}

export default function SubscriptionPage() {
  const [data, setData] = useState<SubscriptionPayload | null>(null);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [showRenewWarning, setShowRenewWarning] = useState(false);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const token = localStorage.getItem("madarik_token") ?? "";
        const { status, body } = await apiRequest<SubscriptionPayload>("/subscription", {
          headers: token ? { Authorization: `Bearer ${token}` } : {},
        });
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setData(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل بيانات الاشتراك.");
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

  const badgeClass =
    data?.status === "active" || data?.status === "lifetime"
      ? "bg-status-success text-white"
      : data?.status === "expiring_soon"
        ? "bg-status-warning text-white"
        : "bg-status-danger text-white";

  const statusLabel =
    data?.status === "active"
      ? "نشط"
      : data?.status === "expiring_soon"
        ? "قارب على الانتهاء"
        : data?.status === "lifetime"
          ? "مدى الحياة"
          : "منتهي";

  return (
    <main className="flex-1 max-w-4xl mx-auto w-full p-6 space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="font-heading font-bold text-2xl text-primary">الاشتراك الحالي</h1>
          <p className="text-sm text-text-secondary">
            التجديد يدوي فقط — لا يوجد تجديد تلقائي (BD-13)
          </p>
        </div>
        <Link href="/subscription/history" className="text-sm text-primary font-bold hover:underline">
          عرض تاريخ الباقات
        </Link>
      </div>

      {errorBanner && (
        <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
          {errorBanner}
        </div>
      )}

      {loading ? (
        <div className="bg-surface-card border border-border-default rounded-xl p-6 h-48 animate-pulse" />
      ) : !data || data.status === "none" || !data.subscription ? (
        <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center space-y-3">
          <p className="text-text-secondary">ليس لديك اشتراك نشط — اشترك الآن</p>
          <Link
            href="/packages"
            className="inline-block bg-primary text-white font-bold px-5 py-2 rounded-lg text-sm"
          >
            تصفح الباقات
          </Link>
        </div>
      ) : (
        <div className="bg-surface-card border border-border-default rounded-xl p-6 space-y-5">
          <div className="flex items-center justify-between">
            <h2 className="font-heading font-bold text-xl">{data.subscription.package.name}</h2>
            <span className={`px-3 py-1 rounded-full text-xs font-bold ${badgeClass}`}>
              {statusLabel}
            </span>
          </div>

          <div className="grid sm:grid-cols-3 gap-4 bg-surface-subtle p-4 rounded-xl text-sm">
            <div>
              <div className="text-xs text-text-muted">نوع الباقة</div>
              <div className="font-bold">{data.subscription.package.duration_type}</div>
            </div>
            <div>
              <div className="text-xs text-text-muted">الفئة العمرية</div>
              <div className="font-bold">{data.subscription.package.age_groups.join("، ")}</div>
            </div>
            <div>
              <div className="text-xs text-text-muted">الأيام المتبقية</div>
              <div className="font-bold">
                {data.status === "lifetime" ? "مدى الحياة" : `${data.remaining_days} يوم`}
              </div>
            </div>
          </div>

          {data.can_renew && (
            <div className="flex justify-end">
              <button
                type="button"
                onClick={() => setShowRenewWarning(true)}
                className="bg-primary hover:bg-primary-hover text-white font-bold px-5 py-2 rounded-lg text-sm"
              >
                تجديد الاشتراك
              </button>
            </div>
          )}
        </div>
      )}

      {showRenewWarning && (
        <div
          role="dialog"
          aria-modal="true"
          className="bg-amber-50 border-2 border-status-warning rounded-xl p-5 space-y-3"
        >
          <h3 className="font-heading font-bold text-amber-900">
            تنبيه التجديد قبل انتهاء الاشتراك (UC-20)
          </h3>
          <p className="text-sm text-amber-900">
            لديك اشتراك نشط حاليًا. في حال تأكيد الاشتراك في باقة جديدة الآن، سيتم إضافة مدة الباقة الجديدة أو تفعيلها وفق سياسة التجديد.
          </p>
          <div className="flex justify-end gap-2">
            <button
              type="button"
              onClick={() => setShowRenewWarning(false)}
              className="bg-white border border-border-default px-4 py-1.5 rounded-lg text-sm"
            >
              إلغاء
            </button>
            <Link
              href="/packages"
              className="bg-status-warning text-white font-bold px-4 py-1.5 rounded-lg text-sm"
            >
              تأكيد الشراء
            </Link>
          </div>
        </div>
      )}
    </main>
  );
}
