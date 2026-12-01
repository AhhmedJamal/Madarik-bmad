"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiRequest } from "@/lib/api-client";

export interface ChildSummary {
  id: number;
  name: string;
  age: number;
  age_group: string;
  is_active: boolean;
  badges_count: number;
}

export default function PortalTopbar({ badgesCount }: { badgesCount?: number }) {
  const router = useRouter();
  const [children, setChildren] = useState<ChildSummary[]>([]);
  const [activeId, setActiveId] = useState<string>("");

  useEffect(() => {
    if (typeof window !== "undefined") {
      setActiveId(localStorage.getItem("madarik_active_child_id") ?? "");
    }
    let mounted = true;
    apiRequest<ChildSummary[]>("/children")
      .then(({ status, body }) => {
        if (mounted && status === 200 && body.success && Array.isArray(body.data)) {
          setChildren(body.data.filter((c) => c.is_active));
        }
      })
      .catch(() => {});
    return () => {
      mounted = false;
    };
  }, []);

  async function handleSwitch(childId: string) {
    if (!childId) return;
    try {
      const { status, body } = await apiRequest<ChildSummary>(`/children/${childId}/switch`, {
        method: "POST",
      });
      if (status === 200 && body.success) {
        localStorage.setItem("madarik_active_child_id", childId);
        setActiveId(childId);
        window.dispatchEvent(new CustomEvent("madarik:child-switched", { detail: childId }));
        router.refresh();
      }
    } catch {
      // Ignore network switch error; user remains on current active child.
    }
  }

  const activeChild = children.find((c) => String(c.id) === activeId);
  const displayedBadges = badgesCount !== undefined ? badgesCount : (activeChild?.badges_count ?? 0);

  return (
    <header className="bg-surface-card border-b border-border-default px-6 h-16 flex items-center justify-between gap-4">
      <Link href="/dashboard" className="font-heading font-bold text-lg text-primary">
        مدارك القراءة
      </Link>

      <div className="flex items-center gap-4">
        {children.length > 0 && (
          <select
            aria-label="تبديل الطفل النشط"
            value={activeId}
            onChange={(e) => handleSwitch(e.target.value)}
            className="bg-surface-subtle border border-border-default rounded-lg px-3 py-1.5 text-sm font-bold"
          >
            <option value="">اختر الطفل</option>
            {children.map((c) => (
              <option key={c.id} value={String(c.id)}>
                {c.name} ({c.age} سنوات · {c.age_group})
              </option>
            ))}
          </select>
        )}

        <Link href="/notifications" aria-label="الإشعارات" className="text-lg">
          🔔
        </Link>

        <div className="flex flex-col items-center">
          <Link href="/settings" className="w-8 h-8 rounded-full bg-secondary text-white text-xs font-bold flex items-center justify-center">
            حسابي
          </Link>
          <Link
            href="/badges"
            aria-label="أوسمتي"
            className="text-[10px] bg-amber-100 text-accent-badge px-1.5 rounded-full font-bold -mt-1 hover:underline"
          >
            🏅 {displayedBadges}
          </Link>
        </div>
      </div>
    </header>
  );
}
