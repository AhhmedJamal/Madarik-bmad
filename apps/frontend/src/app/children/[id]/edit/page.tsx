"use client";

import { Suspense, useEffect, useState } from "react";
import { useParams } from "next/navigation";
import ChildForm from "@/components/ChildForm";
import { apiRequest } from "@/lib/api-client";

interface ChildRecord {
  id: number;
  name: string;
  date_of_birth: string;
  gender: "male" | "female";
}

function EditChildContent() {
  const params = useParams<{ id: string }>();
  const [child, setChild] = useState<ChildRecord | null>(null);
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      try {
        const token = localStorage.getItem("madarik_token") ?? "";
        const { status, body } = await apiRequest<ChildRecord>(`/children/${params.id}`, {
          headers: token ? { Authorization: `Bearer ${token}` } : {},
        });
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setChild(body.data);
        } else {
          setErrorBanner(body.message || "لم يتم العثور على بيانات الطفل.");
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
  }, [params.id]);

  if (loading) {
    return (
      <main className="flex-1 max-w-xl mx-auto w-full p-6">
        <div className="bg-surface-card border border-border-default rounded-xl h-72 animate-pulse" />
      </main>
    );
  }

  if (errorBanner || !child) {
    return (
      <main className="flex-1 max-w-xl mx-auto w-full p-6">
        <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-4 rounded-xl text-sm">
          {errorBanner ?? "لم يتم العثور على بيانات الطفل."}
        </div>
      </main>
    );
  }

  return (
    <ChildForm
      mode="edit"
      childId={String(child.id)}
      initialValues={{
        name: child.name,
        date_of_birth: child.date_of_birth,
        gender: child.gender,
      }}
    />
  );
}

export default function EditChildPage() {
  return (
    <Suspense
      fallback={
        <main className="flex-1 max-w-xl mx-auto w-full p-6">
          <div className="bg-surface-card border border-border-default rounded-xl h-72 animate-pulse" />
        </main>
      }
    >
      <EditChildContent />
    </Suspense>
  );
}
