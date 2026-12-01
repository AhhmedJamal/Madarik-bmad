"use client";

import { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface StoryBlock {
  id: number;
  block_type: "text" | "image";
  content: string | null;
  media_key: string | null;
}

interface StoryDetail {
  id: number;
  code: string;
  title: string;
  access_type: "free" | "paid";
  age_group: string;
  level_name: string;
  outcome_name: string;
  indicator_name: string;
  has_pdf: boolean;
  is_locked: boolean;
  upgrade_required: boolean;
  reading_status: "not_started" | "in_progress" | "completed";
  blocks: StoryBlock[];
}

function StoryDetailContent() {
  const params = useParams<{ id: string }>();
  const [story, setStory] = useState<StoryDetail | null>(null);
  const [loading, setLoading] = useState(true);
  const [starting, setStarting] = useState(false);
  const [downloading, setDownloading] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);
  const [downloadUrl, setDownloadUrl] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const { status, body } = await apiRequest<StoryDetail>(`/stories/${params.id}`);
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setStory(body.data);
        } else {
          setErrorBanner(body.message || "تعذر تحميل تفاصيل القصة.");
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

  async function handleStartReading() {
    if (!story) return;
    setStarting(true);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<{ reading_status: StoryDetail["reading_status"] }>(
        `/stories/${story.id}/start-reading`,
        { method: "POST" }
      );
      if (status === 200 && body.success && body.data) {
        setStory({ ...story, reading_status: body.data.reading_status });
      } else {
        setErrorBanner(body.message || "تعذر تسجيل بدء القراءة.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setStarting(false);
    }
  }

  async function handlePdfDownload() {
    if (!story) return;
    setDownloading(true);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<{ download_url: string }>(
        `/stories/${story.id}/pdf-download`
      );
      if (status === 200 && body.success && body.data?.download_url) {
        setDownloadUrl(body.data.download_url);
      } else {
        setErrorBanner(body.message || "فشل تحميل الملف — حاول مرة أخرى.");
      }
    } catch {
      setErrorBanner("فشل تحميل الملف — حاول مرة أخرى.");
    } finally {
      setDownloading(false);
    }
  }

  const statusLabel =
    story?.reading_status === "completed"
      ? "مكتملة"
      : story?.reading_status === "in_progress"
        ? "قيد القراءة"
        : "لم تبدأ";

  return (
    <>
      <PortalTopbar />
      <main className="flex-1 max-w-4xl mx-auto w-full p-6 space-y-5">
        <Link href="/stories" className="text-sm text-primary font-bold hover:underline">
          ← العودة إلى مكتبة القصص
        </Link>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="bg-surface-card border border-border-default rounded-xl h-80 animate-pulse" />
        ) : !story ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            القصة غير متاحة.
          </div>
        ) : story.is_locked ? (
          <div className="bg-amber-50 border-2 border-status-warning rounded-xl p-6 space-y-3 text-center">
            <h1 className="font-heading font-bold text-xl text-amber-900">{story.title}</h1>
            <p className="text-sm text-amber-900">
              هذه القصة متاحة للمشتركين في باقة الفئة العمرية ({story.age_group}) فقط.
            </p>
            <Link
              href="/packages"
              className="inline-block bg-primary text-white font-bold px-5 py-2 rounded-lg text-sm"
            >
              ترقية الاشتراك
            </Link>
          </div>
        ) : (
          <article className="bg-surface-card border border-border-default rounded-xl overflow-hidden shadow-sm">
            <div className="h-44 bg-gradient-to-l from-primary to-secondary text-white flex flex-col items-center justify-center p-6 text-center">
              <span className="text-xs bg-white/20 px-3 py-0.5 rounded-full font-mono mb-2">
                {story.code}
              </span>
              <h1 className="font-heading font-bold text-2xl">{story.title}</h1>
            </div>

            <div className="p-6 space-y-5">
              <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="space-y-1">
                  <div className="text-xs text-text-muted">
                    {story.level_name} › {story.outcome_name} › {story.indicator_name}
                  </div>
                  <div className="text-xs font-bold text-secondary">
                    حالة القراءة: {statusLabel}
                  </div>
                </div>

                <button
                  type="button"
                  disabled={starting}
                  onClick={handleStartReading}
                  className="bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold px-6 py-2.5 rounded-lg text-sm"
                >
                  {starting ? "جاري التسجيل..." : "بدء القراءة"}
                </button>
              </div>

              <div className="space-y-4 text-lg leading-loose border-t border-border-default pt-4 select-text">
                {story.blocks.map((block) =>
                  block.block_type === "text" ? (
                    <p key={block.id}>{block.content}</p>
                  ) : (
                    <div
                      key={block.id}
                      className="bg-surface-subtle border border-border-default rounded-lg p-4 text-center text-sm text-text-muted"
                    >
                      صورة توضيحية: {block.media_key}
                    </div>
                  )
                )}
              </div>

              <div className="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border-default">
                {story.has_pdf && (
                  <div className="flex items-center gap-3">
                    <button
                      type="button"
                      disabled={downloading}
                      onClick={handlePdfDownload}
                      className="border border-border-default px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-subtle"
                    >
                      {downloading ? "جاري التجهيز..." : "تحميل PDF"}
                    </button>
                    {downloadUrl && (
                      <a href={downloadUrl} download className="text-sm text-primary font-bold underline">
                        اضغط هنا لحفظ الملف
                      </a>
                    )}
                  </div>
                )}

                <Link
                  href={`/stories/${story.id}/quiz`}
                  className="bg-secondary text-white font-bold px-6 py-2.5 rounded-lg text-sm"
                >
                  حل الاختبار
                </Link>
              </div>
            </div>
          </article>
        )}
      </main>
    </>
  );
}

export default function StoryDetailPage() {
  return (
    <Suspense
      fallback={
        <main className="flex-1 max-w-4xl mx-auto w-full p-6">
          <div className="bg-surface-card border border-border-default rounded-xl h-80 animate-pulse" />
        </main>
      }
    >
      <StoryDetailContent />
    </Suspense>
  );
}
