"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { apiRequest } from "@/lib/api-client";

interface HistoryItem {
  id: number;
  package_name: string;
  duration_type: string;
  age_groups: string[];
  price: number;
  currency: string;
  starts_at: string | null;
  ends_at: string | null;
  status: string;
  cancelled_reason: string | null;
  gateway: string | null;
  transaction_id: string | null;
}

export default function SubscriptionHistoryPage() {
  const [statusFilter, setStatusFilter] = useState("all");
  const [items, setItems] = useState<HistoryItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const token = localStorage.getItem("madarik_token") ?? "";
        const qs = statusFilter !== "all" ? `?status=${statusFilter}` : "";
        const { status, body } = await apiRequest<HistoryItem[]>(`/subscription/history${qs}`, {
          headers: token ? { Authorization: `Bearer ${token}` } : {},
        });
        if (!active) return;
        if (status === 200 && body.success && Array.isArray(body.data)) {
          setItems(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل تاريخ الباقات.");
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
  }, [statusFilter]);

  return (
    <main className="flex-1 max-w-6xl mx-auto w-full p-6 space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="font-heading font-bold text-2xl text-primary">تاريخ الباقات</h1>
          <Link href="/subscription" className="text-xs text-text-secondary hover:underline">
            العودة إلى الاشتراك الحالي
          </Link>
        </div>
        <select
          aria-label="فلتر الحالة"
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="bg-surface-card border border-border-default rounded-lg px-3 py-1.5 text-sm"
        >
          <option value="all">الكل</option>
          <option value="active">نشطة</option>
          <option value="expired">منتهية</option>
          <option value="cancelled_renewal">ملغاة</option>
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
          لا توجد باقات سابقة.
        </div>
      ) : (
        <div className="bg-surface-card border border-border-default rounded-xl overflow-x-auto">
          <table className="w-full text-sm text-right">
            <thead className="bg-surface-subtle text-text-secondary">
              <tr>
                <th className="p-3">الاسم</th>
                <th className="p-3">النوع</th>
                <th className="p-3">الفئة العمرية</th>
                <th className="p-3">السعر</th>
                <th className="p-3">الحالة</th>
                <th className="p-3">رقم العملية</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border-default">
              {items.map((item) => (
                <tr key={item.id}>
                  <td className="p-3 font-medium">{item.package_name}</td>
                  <td className="p-3">{item.duration_type}</td>
                  <td className="p-3">{item.age_groups.join("، ")}</td>
                  <td className="p-3">
                    {item.price} {item.currency}
                  </td>
                  <td className="p-3">
                    {item.cancelled_reason ?? item.status}
                  </td>
                  <td className="p-3 font-mono text-xs">{item.transaction_id ?? "—"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </main>
  );
}
