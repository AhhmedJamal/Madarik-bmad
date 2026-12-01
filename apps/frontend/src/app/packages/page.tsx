"use client";

import { useEffect, useState } from "react";
import { apiRequest } from "@/lib/api-client";

interface PackageItem {
  id: number;
  name: string;
  description: string | null;
  audience: "individual" | "school";
  duration_type: string;
  duration_value: number | null;
  age_groups: string[];
  price: number;
  currency: string;
}

export default function PackagesPage() {
  const [audience, setAudience] = useState<"individual" | "school">("individual");
  const [packages, setPackages] = useState<PackageItem[]>([]);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [gateway, setGateway] = useState<"moyasar" | "streampay">("moyasar");
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [checkoutUrl, setCheckoutUrl] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const { status, body } = await apiRequest<{ packages: PackageItem[] }>(
          `/packages?audience=${audience}`
        );
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setPackages(body.data.packages);
          setSelectedId(body.data.packages[0]?.id ?? null);
        } else {
          setErrorBanner(body.message || "تعذر تحميل الباقات.");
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
  }, [audience]);

  async function handleCheckout() {
    if (!selectedId) return;
    setSubmitting(true);
    setErrorBanner(null);
    setCheckoutUrl(null);
    try {
      const token = localStorage.getItem("madarik_token") ?? "";
      const { status, body } = await apiRequest<{ checkout: { checkout_url: string } }>(
        "/subscriptions/checkout",
        {
          method: "POST",
          headers: token ? { Authorization: `Bearer ${token}` } : {},
          body: JSON.stringify({
            package_id: selectedId,
            gateway,
            idempotency_key: crypto.randomUUID(),
          }),
        }
      );

      if ((status === 200 || status === 201) && body.success && body.data?.checkout) {
        setCheckoutUrl(body.data.checkout.checkout_url);
      } else {
        setErrorBanner(body.message || "فشلت عملية بدء الدفع — حاول مرة أخرى.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال ببوابة الدفع.");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <main className="flex-1 max-w-5xl mx-auto w-full p-6 space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="font-heading font-bold text-2xl text-primary">باقات الاشتراك</h1>
          <p className="text-sm text-text-secondary">
            التجديد يدوي فقط — لا يوجد تجديد تلقائي (BD-13)
          </p>
        </div>

        <div className="flex bg-surface-card border border-border-default rounded-lg p-1 gap-1">
          <button
            type="button"
            onClick={() => setAudience("individual")}
            className={`px-4 py-1.5 rounded-md text-sm font-bold ${
              audience === "individual"
                ? "bg-primary text-white"
                : "text-text-secondary hover:bg-surface-subtle"
            }`}
          >
            اشتراك أفراد
          </button>
          <button
            type="button"
            onClick={() => setAudience("school")}
            className={`px-4 py-1.5 rounded-md text-sm font-bold ${
              audience === "school"
                ? "bg-primary text-white"
                : "text-text-secondary hover:bg-surface-subtle"
            }`}
          >
            باقات مدارس
          </button>
        </div>
      </div>

      {errorBanner && (
        <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
          {errorBanner}
        </div>
      )}

      {checkoutUrl && (
        <div className="bg-emerald-50 border border-emerald-200 text-status-success p-4 rounded-lg text-sm flex items-center justify-between gap-3">
          <span>تم تجهيز جلسة الدفع بنجاح.</span>
          <a href={checkoutUrl} className="underline font-bold">
            الانتقال لبوابة الدفع
          </a>
        </div>
      )}

      {audience === "school" ? (
        <div className="bg-surface-card border border-border-default rounded-xl p-6 text-center space-y-2">
          <h2 className="font-heading font-bold text-lg">باقات المدارس</h2>
          <p className="text-sm text-text-secondary">
            لا تتوفر باقات المدارس للدفع الإلكتروني المباشر — يرجى التواصل مع الإدارة لترتيب اشتراك المدرسة.
          </p>
        </div>
      ) : loading ? (
        <div className="grid md:grid-cols-3 gap-5 animate-pulse">
          <div className="h-56 bg-surface-card border border-border-default rounded-xl" />
          <div className="h-56 bg-surface-card border border-border-default rounded-xl" />
          <div className="h-56 bg-surface-card border border-border-default rounded-xl" />
        </div>
      ) : packages.length === 0 ? (
        <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
          لا توجد باقات متاحة حالياً.
        </div>
      ) : (
        <>
          <div className="grid md:grid-cols-3 gap-5">
            {packages.map((pkg) => {
              const selected = pkg.id === selectedId;
              return (
                <div
                  key={pkg.id}
                  className={`bg-surface-card rounded-xl p-5 space-y-4 border-2 ${
                    selected ? "border-primary shadow-sm" : "border-border-default"
                  }`}
                >
                  <div className="flex justify-between items-start gap-2">
                    <h2 className="font-heading font-bold text-lg">{pkg.name}</h2>
                    <span className="bg-primary/10 text-primary text-xs font-bold px-2.5 py-1 rounded-full">
                      {pkg.duration_type}
                    </span>
                  </div>
                  {pkg.description && (
                    <p className="text-sm text-text-secondary">{pkg.description}</p>
                  )}
                  <div className="text-2xl font-heading font-bold text-primary">
                    {pkg.price} <span className="text-sm font-normal text-text-secondary">{pkg.currency}</span>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {pkg.age_groups.map((ag) => (
                      <span key={ag} className="text-xs bg-surface-subtle px-2.5 py-0.5 rounded-full">
                        الفئة: {ag}
                      </span>
                    ))}
                  </div>
                  <button
                    type="button"
                    onClick={() => setSelectedId(pkg.id)}
                    className={`w-full py-2 rounded-lg font-bold text-sm ${
                      selected
                        ? "bg-primary text-white"
                        : "border border-primary text-primary hover:bg-primary/5"
                    }`}
                  >
                    {selected ? "مختارة" : "اختيار الباقة"}
                  </button>
                </div>
              );
            })}
          </div>

          <div className="bg-surface-card border border-border-default rounded-xl p-5 flex flex-wrap items-center justify-between gap-4">
            <div className="flex items-center gap-3 text-sm">
              <span className="font-medium">بوابة الدفع:</span>
              <label className="flex items-center gap-1.5 cursor-pointer">
                <input
                  type="radio"
                  name="gateway"
                  checked={gateway === "moyasar"}
                  onChange={() => setGateway("moyasar")}
                />
                Moyasar
              </label>
              <label className="flex items-center gap-1.5 cursor-pointer">
                <input
                  type="radio"
                  name="gateway"
                  checked={gateway === "streampay"}
                  onChange={() => setGateway("streampay")}
                />
                StreamPay
              </label>
            </div>
            <button
              type="button"
              disabled={!selectedId || submitting}
              onClick={handleCheckout}
              className="bg-status-success disabled:opacity-60 text-white font-bold px-6 py-2.5 rounded-lg"
            >
              {submitting ? "جاري التجهيز..." : "اشترك الآن"}
            </button>
          </div>
        </>
      )}
    </main>
  );
}
