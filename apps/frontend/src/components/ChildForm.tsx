"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiRequest } from "@/lib/api-client";
import { calculateDynamicAge, childSchema } from "@/lib/schemas/child";

interface ChildFormProps {
  mode: "create" | "edit";
  childId?: string;
  initialValues?: {
    name: string;
    date_of_birth: string;
    gender: "male" | "female";
  };
}

export default function ChildForm({ mode, childId, initialValues }: ChildFormProps) {
  const router = useRouter();
  const [name, setName] = useState(initialValues?.name ?? "");
  const [dob, setDob] = useState(initialValues?.date_of_birth ?? "");
  const [gender, setGender] = useState<"male" | "female">(initialValues?.gender ?? "male");
  const [loading, setLoading] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [warningBanner, setWarningBanner] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const { age, ageGroup } = calculateDynamicAge(dob);

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setErrorBanner(null);
    setWarningBanner(null);
    setFieldErrors({});

    const parsed = childSchema.safeParse({ name, date_of_birth: dob, gender });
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
      const token = localStorage.getItem("madarik_token") ?? "";
      const path = mode === "create" ? "/children" : `/children/${childId}`;
      const method = mode === "create" ? "POST" : "PATCH";

      const { status, body } = await apiRequest<{ age_mismatch_warning?: string | null }>(path, {
        method,
        headers: token ? { Authorization: `Bearer ${token}` } : {},
        body: JSON.stringify(parsed.data),
      });

      if ((status === 200 || status === 201) && body.success) {
        if (body.data?.age_mismatch_warning) {
          setWarningBanner(body.data.age_mismatch_warning);
        }
        router.push("/children");
        return;
      }

      if (status === 422 && body.errors) {
        const serverErrors: Record<string, string> = {};
        for (const [k, msgs] of Object.entries(body.errors)) {
          if (msgs[0]) serverErrors[k] = msgs[0];
        }
        setFieldErrors(serverErrors);
      } else {
        setErrorBanner(body.message || "تعذر حفظ بيانات الطفل.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="flex-1 max-w-xl mx-auto w-full p-6">
      <div className="bg-surface-card border border-border-default rounded-xl p-6 space-y-5 shadow-sm">
        <h1 className="font-heading font-bold text-2xl text-primary">
          {mode === "create" ? "إضافة طفل جديد" : "تعديل بيانات الطفل"}
        </h1>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {warningBanner && (
          <div className="bg-amber-50 border border-amber-200 text-amber-900 p-3 rounded-lg text-xs">
            {warningBanner}
          </div>
        )}

        <form onSubmit={handleSubmit} noValidate className="space-y-4">
          <div>
            <label htmlFor="child_name" className="block text-sm font-medium mb-1">
              اسم الطفل (بحد أقصى 50 حرفاً) <span className="text-status-danger">*</span>
            </label>
            <input
              id="child_name"
              type="text"
              maxLength={50}
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full border border-border-default rounded-lg px-3 py-2"
            />
            {fieldErrors.name && <p className="mt-1 text-xs text-status-danger">{fieldErrors.name}</p>}
          </div>

          <div>
            <label htmlFor="date_of_birth" className="block text-sm font-medium mb-1">
              تاريخ الميلاد <span className="text-status-danger">*</span>
            </label>
            <input
              id="date_of_birth"
              type="date"
              value={dob}
              onChange={(e) => setDob(e.target.value)}
              className="w-full border border-border-default rounded-lg px-3 py-2"
            />
            {fieldErrors.date_of_birth && (
              <p className="mt-1 text-xs text-status-danger">{fieldErrors.date_of_birth}</p>
            )}
          </div>

          <div className="grid grid-cols-2 gap-3 bg-surface-subtle p-3 rounded-lg text-sm">
            <div>
              <span className="text-text-muted">العمر المحسوب: </span>
              <strong>{age !== null ? `${age} سنوات` : "—"}</strong>
            </div>
            <div>
              <span className="text-text-muted">الفئة العمرية: </span>
              <span className="bg-primary/10 text-primary px-2 py-0.5 rounded-full font-bold text-xs">
                {ageGroup ?? "—"}
              </span>
            </div>
          </div>

          <div>
            <span className="block text-sm font-medium mb-1">
              النوع <span className="text-status-danger">*</span>
            </span>
            <div className="flex gap-4 text-sm">
              <label className="flex items-center gap-2 cursor-pointer">
                <input
                  type="radio"
                  name="gender"
                  checked={gender === "male"}
                  onChange={() => setGender("male")}
                />
                ذكر
              </label>
              <label className="flex items-center gap-2 cursor-pointer">
                <input
                  type="radio"
                  name="gender"
                  checked={gender === "female"}
                  onChange={() => setGender("female")}
                />
                أنثى
              </label>
            </div>
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Link href="/children" className="border border-border-default px-4 py-2 rounded-lg text-sm">
              إلغاء
            </Link>
            <button
              type="submit"
              disabled={loading}
              className="bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold px-6 py-2 rounded-lg text-sm"
            >
              {loading ? "جاري الحفظ..." : mode === "create" ? "حفظ" : "حفظ التعديلات"}
            </button>
          </div>
        </form>
      </div>
    </main>
  );
}
