"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiRequest } from "@/lib/api-client";
import { normalizePhone, registerSchema, verifyOtpSchema } from "@/lib/schemas/auth";

export default function RegisterPage() {
  const router = useRouter();
  const [step, setStep] = useState<"register" | "otp">("register");
  const [username, setUsername] = useState("");
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [otpCode, setOtpCode] = useState("");
  const [loading, setLoading] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  async function handleRegister(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setFieldErrors({});

    const parsed = registerSchema.safeParse({
      username,
      phone,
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
      const { status, body } = await apiRequest("/auth/register", {
        method: "POST",
        body: JSON.stringify(parsed.data),
      });

      if (status >= 200 && status < 300 && body.success) {
        setPhone(normalizePhone(phone));
        setStep("otp");
        return;
      }

      if (status === 422 && body.errors) {
        const serverErrors: Record<string, string> = {};
        for (const [k, msgs] of Object.entries(body.errors)) {
          if (msgs[0]) serverErrors[k] = msgs[0];
        }
        setFieldErrors(serverErrors);
      } else {
        setErrorBanner(body.message || "حدث خطأ أثناء إنشاء الحساب.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم. حاول مرة أخرى.");
    } finally {
      setLoading(false);
    }
  }

  async function handleVerifyOtp(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setFieldErrors({});

    const parsed = verifyOtpSchema.safeParse({ phone, code: otpCode });
    if (!parsed.success) {
      setFieldErrors({ code: parsed.error.issues[0]?.message ?? "رمز غير صالح." });
      return;
    }

    setLoading(true);
    try {
      const { status, body } = await apiRequest<{ token: string }>("/auth/verify-otp", {
        method: "POST",
        body: JSON.stringify({ ...parsed.data, purpose: "register" }),
      });

      if (status === 200 && body.success && body.data?.token) {
        localStorage.setItem("madarik_token", body.data.token);
        router.push("/packages");
        return;
      }

      setErrorBanner(body.message || "الرمز غير صحيح أو منتهي الصلاحية.");
    } catch {
      setErrorBanner("تعذر التحقق من الرمز. حاول مرة أخرى.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="flex-1 flex items-center justify-center p-6">
      <div className="w-full max-w-md bg-surface-card border border-border-default rounded-xl p-6 shadow-sm space-y-5">
        <div className="text-center space-y-1">
          <h1 className="font-heading font-bold text-2xl text-primary">
            {step === "register" ? "إنشاء حساب جديد" : "تأكيد رقم الهاتف (OTP)"}
          </h1>
          <p className="text-sm text-text-secondary">
            {step === "register"
              ? "أنشئ حسابك في منصة مدارك القراءة"
              : `أدخل رمز التحقق المرسل إلى ${phone}`}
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

        {step === "register" ? (
          <form onSubmit={handleRegister} noValidate className="space-y-4">
            <div>
              <label htmlFor="username" className="block text-sm font-medium mb-1">
                اسم المستخدم <span className="text-status-danger">*</span>
              </label>
              <input
                id="username"
                type="text"
                value={username}
                onChange={(e) => setUsername(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"
              />
              {fieldErrors.username && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.username}</p>
              )}
            </div>

            <div>
              <label htmlFor="phone" className="block text-sm font-medium mb-1">
                رقم الهاتف <span className="text-status-danger">*</span>
              </label>
              <input
                id="phone"
                type="tel"
                dir="ltr"
                placeholder="+966501234567"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 text-left focus:outline-none focus:ring-2 focus:ring-primary"
              />
              {fieldErrors.phone && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.phone}</p>
              )}
            </div>

            <div>
              <label htmlFor="password" className="block text-sm font-medium mb-1">
                الرقم السري (8 أحرف على الأقل) <span className="text-status-danger">*</span>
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

            <div>
              <label htmlFor="password_confirmation" className="block text-sm font-medium mb-1">
                تأكيد الرقم السري <span className="text-status-danger">*</span>
              </label>
              <input
                id="password_confirmation"
                type="password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"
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
              {loading ? "جاري الإرسال..." : "إنشاء الحساب وإرسال رمز التحقق"}
            </button>
          </form>
        ) : (
          <form onSubmit={handleVerifyOtp} noValidate className="space-y-4">
            <div>
              <label htmlFor="otp_code" className="block text-sm font-medium mb-1">
                رمز التحقق (6 أرقام) <span className="text-status-danger">*</span>
              </label>
              <input
                id="otp_code"
                type="text"
                dir="ltr"
                maxLength={6}
                value={otpCode}
                onChange={(e) => setOtpCode(e.target.value)}
                className="w-full border border-border-default rounded-lg px-3 py-2 text-center tracking-widest font-bold"
              />
              {fieldErrors.code && (
                <p className="mt-1 text-xs text-status-danger">{fieldErrors.code}</p>
              )}
            </div>
            <button
              type="submit"
              disabled={loading}
              className="w-full bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold py-2.5 rounded-lg"
            >
              {loading ? "جاري التحقق..." : "تأكيد الرمز"}
            </button>
          </form>
        )}

        <div className="text-center text-sm pt-2 border-t border-border-default">
          <Link href="/login" className="text-primary hover:underline">
            لديك حساب بالفعل؟ تسجيل الدخول
          </Link>
        </div>
      </div>
    </main>
  );
}
