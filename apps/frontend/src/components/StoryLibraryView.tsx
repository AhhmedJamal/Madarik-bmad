"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface StoryCard {
  id: number;
  code: string;
  title: string;
  access_type: "free" | "paid";
  age_group: string;
  level_name: string;
  outcome_name: string;
  indicator_name: string;
  is_locked: boolean;
  upgrade_required: boolean;
  reading_status: "not_started" | "in_progress" | "completed";
}

interface StoriesPayload {
  stories: StoryCard[];
  has_active_subscription: boolean;
  package_age_groups: string[];
}

export default function StoryLibraryView({ title, subtitle }: { title: string; subtitle: string }) {
  const [stories, setStories] = useState<StoryCard[]>([]);
  const [levelFilter, setLevelFilter] = useState("");
  const [searchQuery, setSearchQuery] = useState("");
  const [loading, setLoading] = useState(true);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [lockedStory, setLockedStory] = useState<StoryCard | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const params = new URLSearchParams();
        if (levelFilter) params.set("level", levelFilter);
        if (searchQuery.trim()) params.set("q", searchQuery.trim());
        const qs = params.toString() ? `?${params.toString()}` : "";

        const { status, body } = await apiRequest<StoriesPayload>(`/stories${qs}`);
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setStories(body.data.stories);
        } else {
          setErrorBanner(body.message || "تعذر تحميل القصص.");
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
  }, [levelFilter, searchQuery]);

  const progressLabel = (s: StoryCard["reading_status"]) =>
    s === "completed" ? "مكتملة" : s === "in_progress" ? "قيد القراءة" : "لم تبدأ";

  return (
    <>
      <PortalTopbar />
      <main className="flex-1 max-w-6xl mx-auto w-full p-6 space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">{title}</h1>
            <p className="text-sm text-text-secondary">{subtitle}</p>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <input
              type="search"
              placeholder="ابحث بعنوان القصة أو الكود..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              className="bg-surface-card border border-border-default rounded-lg px-3 py-1.5 text-sm"
            />
            <div className="flex bg-surface-card border border-border-default rounded-lg p-1 gap-1 text-xs font-bold">
              {["", "المستوى 1", "المستوى 2", "المستوى 3"].map((lvl) => (
                <button
                  key={lvl || "all"}
                  type="button"
                  onClick={() => setLevelFilter(lvl)}
                  className={`px-3 py-1 rounded ${
                    levelFilter === lvl ? "bg-primary text-white" : "text-text-secondary hover:bg-surface-subtle"
                  }`}
                >
                  {lvl || "الكل"}
                </button>
              ))}
            </div>
          </div>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="grid md:grid-cols-3 gap-5 animate-pulse">
            <div className="h-60 bg-surface-card border rounded-xl" />
            <div className="h-60 bg-surface-card border rounded-xl" />
            <div className="h-60 bg-surface-card border rounded-xl" />
          </div>
        ) : stories.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            لا توجد قصص متاحة حالياً.
          </div>
        ) : (
          <div className="grid md:grid-cols-3 gap-5">
            {stories.map((story) => (
              <article
                key={story.id}
                className="bg-surface-card border border-border-default rounded-xl overflow-hidden flex flex-col justify-between p-4 space-y-3"
              >
                <div className="space-y-2">
                  <div className="flex justify-between items-center text-xs">
                    <span className="bg-surface-subtle px-2 py-0.5 rounded-full font-mono">
                      {story.code}
                    </span>
                    <span
                      className={`px-2 py-0.5 rounded-full font-bold ${
                        story.is_locked
                          ? "bg-amber-100 text-accent-badge"
                          : story.access_type === "free"
                            ? "bg-status-success/15 text-status-success"
                            : "bg-primary/10 text-primary"
                      }`}
                    >
                      {story.is_locked ? "🔒 مقفلة" : story.access_type === "free" ? "مجانية" : "مدفوعة"}
                    </span>
                  </div>

                  <h2 className="font-heading font-bold text-lg">{story.title}</h2>
                  <div className="text-xs text-text-muted">
                    {story.level_name} › {story.outcome_name} › {story.indicator_name}
                  </div>
                  <div className="flex items-center justify-between text-xs pt-1">
                    <span className="bg-surface-subtle px-2 py-0.5 rounded-full">
                      الفئة {story.age_group}
                    </span>
                    <span className="text-secondary font-bold">
                      {progressLabel(story.reading_status)}
                    </span>
                  </div>
                </div>

                {story.is_locked ? (
                  <button
                    type="button"
                    onClick={() => setLockedStory(story)}
                    className="w-full border border-accent-badge text-accent-badge font-bold py-2 rounded-lg text-sm"
                  >
                    ترقية الاشتراك لفتح القصة
                  </button>
                ) : (
                  <Link
                    href={`/stories/${story.id}`}
                    className="block text-center w-full bg-primary hover:bg-primary-hover text-white font-bold py-2 rounded-lg text-sm"
                  >
                    ابدأ القراءة
                  </Link>
                )}
              </article>
            ))}
          </div>
        )}

        {lockedStory && (
          <div
            role="dialog"
            aria-modal="true"
            className="bg-amber-50 border-2 border-status-warning rounded-xl p-5 space-y-3"
          >
            <h3 className="font-heading font-bold text-amber-900">
              القصة &quot;{lockedStory.title}&quot; متاحة ضمن الباقة المدفوعة
            </h3>
            <p className="text-sm text-amber-900">
              اشترك أو جدد باقتك للفئة العمرية ({lockedStory.age_group}) للوصول إلى هذه القصة.
            </p>
            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={() => setLockedStory(null)}
                className="bg-white border border-border-default px-4 py-1.5 rounded-lg text-sm"
              >
                إغلاق
              </button>
              <Link
                href="/packages"
                className="bg-primary text-white font-bold px-4 py-1.5 rounded-lg text-sm"
              >
                عرض الباقات
              </Link>
            </div>
          </div>
        )}
      </main>
    </>
  );
}
