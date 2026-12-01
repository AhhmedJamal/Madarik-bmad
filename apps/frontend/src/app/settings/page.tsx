"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";
import { passwordUpdateSchema, profileUpdateSchema } from "@/lib/schemas/account";

interface AccountProfile {
  id: number;
  username: string;
  phone: string;
  role: string;
  status: string;
}

export default function SettingsPage() {
  const router = useRouter();
  const [loading, setLoading] = useState(true);
  const [profile, setProfile] = useState<AccountProfile | null>(null);

  const [username, setUsername] = useState("");
  const [phone, setPhone] = useState("");
  const [profileSaving, setProfileSaving] = useState(false);
  const [profileMsg, setProfileMsg] = useState<{ type: "success" | "error"; text: string } | null>(null);

  const [currentPassword, setCurrentPassword] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [passwordSaving, setPasswordSaving] = useState(false);
  const [passwordMsg, setPasswordMsg] = useState<{ type: "success" | "error"; text: string } | null>(null);

  const [showDeactivateModal, setShowDeactivateModal] = useState(false);
  const [deactivating, setDeactivating] = useState(false);
  const [deactivateError, setDeactivateError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      try {
        const { status, body } = await apiRequest<AccountProfile>("/account");
        if (!active) return;
        if (status === 401) {
          localStorage.removeItem("madarik_token");
          router.push("/login");
          return;
        }
        if (status === 200 && body.success && body.data) {
          setProfile(body.data);
          setUsername(body.data.username ?? "");
          setPhone(body.data.phone ?? "");
        } else {
          setProfileMsg({ type: "error", text: body.message || "تعذر جلب بيانات الحساب." });
        }
      } catch {
        if (active) {
          setProfileMsg({ type: "error", text: "تعذر الاتصال بالخادم." });
        }
      } finally {
        if (active) setLoading(false);
      }
    }
    load();
    return () => {
      active = false;
    };
  }, [router]);

  async function handleProfileSubmit(e: React.FormEvent) {
    e.preventDefault();
    setProfileMsg(null);

    const parsed = profileUpdateSchema.safeParse({ username, phone });
    if (!parsed.success) {
      setProfileMsg({ type: "error", text: parsed.error.issues[0]?.message || "يرجى التحقق من البيانات." });
      return;
    }

    setProfileSaving(true);
    try {
      const { status, body } = await apiRequest<AccountProfile>("/account", {
        method: "PATCH",
        body: JSON.stringify(parsed.data),
      });
      if (status === 401) {
        localStorage.removeItem("madarik_token");
        router.push("/login");
        return;
      }
      if (status === 200 && body.success && body.data) {
        setProfile(body.data);
        setProfileMsg({ type: "success", text: body.message || "تم تحديث بيانات الحساب بنجاح." });
      } else {
        const firstErr = body.errors ? Object.values(body.errors)[0]?.[0] : null;
        setProfileMsg({ type: "error", text: firstErr || body.message || "تعذر تحديث البيانات." });
      }
    } catch {
      setProfileMsg({ type: "error", text: "تعذر الاتصال بالخادم." });
    } finally {
      setProfileSaving(false);
    }
  }

  async function handlePasswordSubmit(e: React.FormEvent) {
    e.preventDefault();
    setPasswordMsg(null);

    const parsed = passwordUpdateSchema.safeParse({
      current_password: currentPassword,
      password,
      password_confirmation: passwordConfirmation,
    });
    if (!parsed.success) {
      setPasswordMsg({ type: "error", text: parsed.error.issues[0]?.message || "يرجى التحقق من كلمة المرور." });
      return;
    }

    setPasswordSaving(true);
    try {
      const { status, body } = await apiRequest("/account/password", {
        method: "PATCH",
        body: JSON.stringify(parsed.data),
      });
      if (status === 401) {
        localStorage.removeItem("madarik_token");
        router.push("/login");
        return;
      }
      if (status === 200 && body.success) {
        setCurrentPassword("");
        setPassword("");
        setPasswordConfirmation("");
        setPasswordMsg({ type: "success", text: body.message || "تم تحديث كلمة المرور بنجاح." });
      } else {
        const firstErr = body.errors ? Object.values(body.errors)[0]?.[0] : null;
        setPasswordMsg({ type: "error", text: firstErr || body.message || "تعذر تحديث كلمة المرور." });
      }
    } catch {
      setPasswordMsg({ type: "error", text: "تعذر الاتصال بالخادم." });
    } finally {
      setPasswordSaving(false);
    }
  }

  async function handleConfirmDeactivate() {
    setDeactivating(true);
    setDeactivateError(null);
    try {
      const { status, body } = await apiRequest("/account/deactivate", {
        method: "POST",
      });
      if (status === 200 && body.success) {
        localStorage.removeItem("madarik_token");
        localStorage.removeItem("madarik_active_child_id");
        router.push("/login");
      } else {
        setDeactivateError(body.message || "تعذر تعطيل الحساب.");
      }
    } catch {
      setDeactivateError("تعذر الاتصال بالخادم.");
    } finally {
      setDeactivating(false);
    }
  }

  return (
    <div dir="rtl" lang="ar" className="min-h-screen bg-surface-bg flex flex-col">
      <PortalTopbar />
      <main className="flex-1 max-w-3xl mx-auto w-full p-6 space-y-6">
        <div>
          <h1 className="font-heading font-bold text-2xl text-primary">إعدادات الحساب</h1>
          <p className="text-sm text-text-secondary">
            إدارة بيانات الحساب، تحديث كلمة المرور، أو تعطيل الحساب مؤقتاً.
          </p>
        </div>

        {loading ? (
          <div className="space-y-4">
            <div className="bg-surface-card border border-border-default rounded-xl h-48 animate-pulse" />
            <div className="bg-surface-card border border-border-default rounded-xl h-48 animate-pulse" />
          </div>
        ) : (
          <>
            <section className="bg-surface-card border border-border-default rounded-xl p-5 space-y-4">
              <h2 className="font-heading font-bold text-lg text-text-primary">البيانات الأساسية</h2>
              {profileMsg && (
                <div
                  role="alert"
                  className={`p-3 rounded-lg text-sm border ${
                    profileMsg.type === "success"
                      ? "bg-emerald-50 border-emerald-200 text-status-success"
                      : "bg-red-50 border-red-200 text-status-danger"
                  }`}
                >
                  {profileMsg.text}
                </div>
              )}
              <form onSubmit={handleProfileSubmit} className="space-y-4">
                <div className="space-y-1">
                  <label htmlFor="settings-username" className="block text-sm font-bold">
                    اسم المستخدم
                  </label>
                  <input
                    id="settings-username"
                    type="text"
                    value={username}
                    onChange={(e) => setUsername(e.target.value)}
                    className="w-full border border-border-default rounded-lg px-3 py-2 text-sm bg-surface-subtle"
                  />
                </div>
                <div className="space-y-1">
                  <label htmlFor="settings-phone" className="block text-sm font-bold">
                    رقم الهاتف
                  </label>
                  <input
                    id="settings-phone"
                    type="text"
                    dir="ltr"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    className="w-full border border-border-default rounded-lg px-3 py-2 text-sm bg-surface-subtle text-right"
                  />
                </div>
                <button
                  type="submit"
                  disabled={profileSaving}
                  className="px-5 py-2 rounded-lg bg-primary text-white text-sm font-bold disabled:opacity-50"
                >
                  {profileSaving ? "جارٍ الحفظ..." : "حفظ البيانات"}
                </button>
              </form>
            </section>

            <section className="bg-surface-card border border-border-default rounded-xl p-5 space-y-4">
              <h2 className="font-heading font-bold text-lg text-text-primary">تغيير كلمة المرور</h2>
              {passwordMsg && (
                <div
                  role="alert"
                  className={`p-3 rounded-lg text-sm border ${
                    passwordMsg.type === "success"
                      ? "bg-emerald-50 border-emerald-200 text-status-success"
                      : "bg-red-50 border-red-200 text-status-danger"
                  }`}
                >
                  {passwordMsg.text}
                </div>
              )}
              <form onSubmit={handlePasswordSubmit} className="space-y-4">
                <div className="space-y-1">
                  <label htmlFor="current-password" className="block text-sm font-bold">
                    كلمة المرور الحالية
                  </label>
                  <input
                    id="current-password"
                    type="password"
                    value={currentPassword}
                    onChange={(e) => setCurrentPassword(e.target.value)}
                    className="w-full border border-border-default rounded-lg px-3 py-2 text-sm bg-surface-subtle"
                  />
                </div>
                <div className="space-y-1">
                  <label htmlFor="new-password" className="block text-sm font-bold">
                    كلمة المرور الجديدة
                  </label>
                  <input
                    id="new-password"
                    type="password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="w-full border border-border-default rounded-lg px-3 py-2 text-sm bg-surface-subtle"
                  />
                </div>
                <div className="space-y-1">
                  <label htmlFor="confirm-password" className="block text-sm font-bold">
                    تأكيد كلمة المرور الجديدة
                  </label>
                  <input
                    id="confirm-password"
                    type="password"
                    value={passwordConfirmation}
                    onChange={(e) => setPasswordConfirmation(e.target.value)}
                    className="w-full border border-border-default rounded-lg px-3 py-2 text-sm bg-surface-subtle"
                  />
                </div>
                <button
                  type="submit"
                  disabled={passwordSaving}
                  className="px-5 py-2 rounded-lg bg-secondary text-white text-sm font-bold disabled:opacity-50"
                >
                  {passwordSaving ? "جارٍ التحديث..." : "تحديث كلمة المرور"}
                </button>
              </form>
            </section>

            {(profile?.role === "parent" || profile?.role === "free_client") && (
              <section className="bg-red-50 border border-red-200 rounded-xl p-5 space-y-3">
                <h2 className="font-heading font-bold text-lg text-status-danger">منطقة الخطر — تعطيل الحساب</h2>
                <p className="text-sm text-red-900">
                  سيتم تعطيل حسابك وحسابات جميع أطفالك مؤقتاً مع الاحتفاظ بسجلات القراءة والاختبارات والأوسمة دون حذفها.
                </p>
                <button
                  type="button"
                  onClick={() => {
                    setDeactivateError(null);
                    setShowDeactivateModal(true);
                  }}
                  className="px-4 py-2 rounded-lg bg-status-danger text-white text-sm font-bold hover:opacity-90"
                >
                  تعطيل الحساب
                </button>
              </section>
            )}
          </>
        )}
      </main>

      {showDeactivateModal && (
        <div
          role="dialog"
          aria-modal="true"
          aria-labelledby="deactivate-modal-title"
          className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
        >
          <div className="bg-surface-card border border-border-default rounded-2xl max-w-md w-full p-6 space-y-4">
            <h3 id="deactivate-modal-title" className="font-heading font-bold text-lg text-status-danger">
              تأكيد تعطيل الحساب
            </h3>
            <p className="text-sm text-text-secondary">
              هل أنت متأكد من رغبتك في تعطيل الحساب؟ سيتم تسجيل خروجك وتعطيل جميع حسابات الأطفال الفرعية مع حفظ حالتها وسجلاتها.
            </p>
            {deactivateError && (
              <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-2.5 rounded-lg text-xs">
                {deactivateError}
              </div>
            )}
            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                disabled={deactivating}
                onClick={() => setShowDeactivateModal(false)}
                className="px-4 py-2 rounded-lg border border-border-default text-sm font-bold"
              >
                إلغاء
              </button>
              <button
                type="button"
                disabled={deactivating}
                onClick={handleConfirmDeactivate}
                className="px-4 py-2 rounded-lg bg-status-danger text-white text-sm font-bold disabled:opacity-50"
              >
                {deactivating ? "جارٍ التعطيل..." : "تأكيد تعطيل الحساب"}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
