"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiRequest } from "@/lib/api-client";
import { loginSchema } from "@/lib/schemas/auth";

interface LoginResponse {
  token: string;
  redirect_target: string;
  account: { id: number; username: string; phone: string; role: string };
}

export default function LoginPage() {
  const router = useRouter();
  const [identifier, setIdentifier] = useState("");
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setFieldErrors({});

    const parsed = loginSchema.safeParse({ identifier, password });
    if (!parsed.success) {
      const nextErrors: Record<string, string> = {};
      for (const issue of parsed.error.issues) {
        const key = String(issue.path[0] ?? "form");
        if (!nextErrors[key]) nextErrors[key] = issue.message;
      }
      setFieldErrors(nextErrors);
      return;
    }

    setLoading(true);
    try {
      const { status, body } = await apiRequest<LoginResponse>("/auth/login", {
        method: "POST",
        body: JSON.stringify(parsed.data),
      });

      if (status === 200 && body.success && body.data?.token) {
        localStorage.setItem("madarik_token", body.data.token);
        localStorage.setItem("madarik_role", body.data.account.role);
        router.push(body.data.redirect_target || "/dashboard");
        return;
      }

      if (status === 422 && body.errors) {
        const serverErrors: Record<string, string> = {};
        for (const [k, msgs] of Object.entries(body.errors)) {
          if (msgs[0]) serverErrors[k] = msgs[0];
        }
        setFieldErrors(serverErrors);
      } else {
        setErrorBanner(body.message || "رقم الهاتف أو الرقم السري غير صحيح.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم. حاول مرة أخرى.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="flex-1 flex items-center justify-center p-6">
      <div className="w-full max-w-md bg-surface-card border border-border-default rounded-xl p-6 shadow-sm space-y-5">
        <div className="text-center space-y-1">
          <h1 className="font-heading font-bold text-2xl text-primary">تسجيل الدخول الموحد</h1>
          <p className="text-sm text-text-secondary">
            لأولياء الأمور، العملاء المجانيين، وطلاب المدارس
          </p>
        </div>

        {errorBanner && (
          <div
            role="alert"
            className="bg-red-50 border border-red-200 text-status-danger text-sm p-3 rounded-lg"
          >
            {errorBanner}
          </div>
        )}

        <form onSubmit={handleSubmit} noValidate className="space-y-4">
          <div>
            <label htmlFor="identifier" className="block text-sm font-medium mb-1">
              رقم الهاتف أو اسم المستخدم <span className="text-status-danger">*</span>
            </label>
            <input
              id="identifier"
              type="text"
              dir="ltr"
              placeholder="+966501234567 / username"
              value={identifier}
              onChange={(e) => setIdentifier(e.target.value)}
              className="w-full border border-border-default rounded-lg px-3 py-2 text-left focus:outline-none focus:ring-2 focus:ring-primary"
            />
            {fieldErrors.identifier && (
              <p className="mt-1 text-xs text-status-danger">{fieldErrors.identifier}</p>
            )}
          </div>

          <div>
            <label htmlFor="password" className="block text-sm font-medium mb-1">
              الرقم السري <span className="text-status-danger">*</span>
            </label>
            <input
              id="password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full border border-border-default rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"
            />
            {fieldErrors.password && (
              <p className="mt-1 text-xs text-status-danger">{fieldErrors.password}</p>
            )}
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold py-2.5 rounded-lg"
          >
            {loading ? "جاري الدخول..." : "تسجيل الدخول"}
          </button>
        </form>

        <div className="flex justify-between text-sm pt-2 border-t border-border-default">
          <Link href="/forgot-password" className="text-primary hover:underline">
            نسيت الرقم السري؟
          </Link>
          <Link href="/register" className="text-secondary font-medium hover:underline">
            إنشاء حساب جديد
          </Link>
        </div>
      </div>
    </main>
  );
}
