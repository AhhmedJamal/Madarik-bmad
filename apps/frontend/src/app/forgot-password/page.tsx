"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiRequest } from "@/lib/api-client";
import {
  forgotPasswordSchema,
  normalizePhone,
  resetPasswordSchema,
} from "@/lib/schemas/auth";

export default function ForgotPasswordPage() {
  const router = useRouter();
  const [step, setStep] = useState<"phone" | "reset">("phone");
  const [phone, setPhone] = useState("");
  const [code, setCode] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [loading, setLoading] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  async function handleSendOtp(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setFieldErrors({});

    const parsed = forgotPasswordSchema.safeParse({ phone });
    if (!parsed.success) {
      setFieldErrors({ phone: parsed.error.issues[0]?.message ?? "رقم الهاتف غير صالح." });
      return;
    }

    setLoading(true);
    try {
      const { status, body } = await apiRequest("/auth/forgot-password", {
        method: "POST",
        body: JSON.stringify(parsed.data),
      });

      if (status === 200 && body.success) {
        setPhone(normalizePhone(phone));
        setStep("reset");
        return;
      }

      setErrorBanner(body.message || "رقم الهاتف غير مسجل.");
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم. حاول مرة أخرى.");
    } finally {
      setLoading(false);
    }
  }

  async function handleReset(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setFieldErrors({});

    const parsed = resetPasswordSchema.safeParse({
      phone,
      code,
      password,
      password_confirmation: passwordConfirmation,
    });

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
      const { status, body } = await apiRequest("/auth/reset-password", {
        method: "POST",
        body: JSON.stringify(parsed.data),
      });

      if (status === 200 && body.success) {
        router.push("/login");
        return;
      }

      setErrorBanner(body.message || "الرمز غير صحيح أو منتهي الصلاحية.");
    } catch {
      setErrorBanner("تعذر إعادة تعيين الرقم السري.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="flex-1 flex items-center justify-center p-6">
      <div className="w-full max-w-md bg-surface-card border border-border-default rounded-xl p-6 shadow-sm space-y-5">
        <div className="text-center space-y-1">
          <h1 className="font-heading font-bold text-2xl text-primary">استعادة الرقم السري</h1>
          <p className="text-sm text-text-secondary">عبر رمز التحقق OTP</p>
        </div>

        {errorBanner && (
          <div
            role="alert"
            className="bg-red-50 border border-red-200 text-status-danger text-sm p-3 rounded-lg"
          >
            {errorBanner}
          </div>
        )}

        {step === "phone" ? (
          <form onSubmit={handleSendOtp} noValidate className="space-y-4">
            <div>
              <label htmlFor="phone" className="block text-sm font-medium mb-1">
                رقم الهاتف المسجل <span className="text-status-danger">*</span>
              </label>
              <input
                id="phone"
                type="tel"
                dir="ltr"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 text-left"
              />
              {fieldErrors.phone && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.phone}</p>
              )}
            </div>
            <button
              type="submit"
              disabled={loading}
              className="w-full bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold py-2.5 rounded-lg"
            >
              {loading ? "جاري الإرسال..." : "إرسال رمز التحقق"}
            </button>
          </form>
        ) : (
          <form onSubmit={handleReset} noValidate className="space-y-4">
            <div>
              <label htmlFor="code" className="block text-sm font-medium mb-1">
                رمز التحقق (6 أرقام) <span className="text-status-danger">*</span>
              </label>
              <input
                id="code"
                type="text"
                dir="ltr"
                maxLength={6}
                value={code}
                onChange={(e) => setCode(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 text-center tracking-widest font-bold"
              />
              {fieldErrors.code && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.code}</p>
              )}
            </div>
            <div>
              <label htmlFor="password" className="block text-sm font-medium mb-1">
                الرقم السري الجديد (8 أحرف على الأقل) <span className="text-status-danger">*</span>
              </label>
              <input
                id="password"
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2"
              />
              {fieldErrors.password && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.password}</p>
              )}
            </div>
            <div>
              <label htmlFor="password_confirmation" className="block text-sm font-medium mb-1">
                تأكيد الرقم السري <span className="text-status-danger">*</span>
              </label>
              <input
                id="password_confirmation"
                type="password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2"
              />
              {fieldErrors.password_confirmation && (
                <p className="mt-1 text-xs text-status-danger">
                  {fieldErrors.password_confirmation}
                </p>
              )}
            </div>
            <button
              type="submit"
              disabled={loading}
              className="w-full bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold py-2.5 rounded-lg"
            >
              {loading ? "جاري التحديث..." : "إعادة تعيين الرقم السري"}
            </button>
          </form>
        )}

        <div className="text-center text-sm pt-2 border-t border-border-default">
          <Link href="/login" className="text-primary hover:underline">
            العودة إلى تسجيل الدخول
          </Link>
        </div>
      </div>
    </main>
  );
}
