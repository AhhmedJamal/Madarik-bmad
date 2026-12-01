"use client";

import { Suspense, useEffect, useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface QuizQuestionItem {
  id: number;
  question_type: "mcq" | "tf";
  question_text: string;
  options: string[];
}

interface QuizPayload {
  quiz_id: number;
  story_id: number;
  story_title: string;
  max_score: number;
  attempts_count: number;
  highest_score: number;
  questions: QuizQuestionItem[];
}

interface AwardedBadgeSummary {
  id: number;
  name: string;
  description: string;
  icon_key?: string | null;
}

interface SubmitResult {
  score: number;
  max_score: number;
  percentage: number;
  attempts_count: number;
  previous_highest_score: number;
  highest_score: number;
  newly_awarded_badges?: AwardedBadgeSummary[];
  badges_count?: number;
}

function QuizRunnerContent() {
  const params = useParams<{ id: string }>();
  const [quiz, setQuiz] = useState<QuizPayload | null>(null);
  const [attemptId, setAttemptId] = useState<number | null>(null);
  const [answers, setAnswers] = useState<Record<string, string>>({});
  const [result, setResult] = useState<SubmitResult | null>(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    async function load() {
      setLoading(true);
      setErrorBanner(null);
      try {
        const { status, body } = await apiRequest<QuizPayload>(`/stories/${params.id}/quiz`);
        if (!active) return;
        if (status === 200 && body.success && body.data) {
          setQuiz(body.data);
          const startRes = await apiRequest<{ attempt_id: number }>(
            `/stories/${params.id}/quiz/start`,
            { method: "POST" }
          );
          if (active && startRes.status === 201 && startRes.body.data) {
            setAttemptId(startRes.body.data.attempt_id);
          }
        } else {
          setErrorBanner(body.message || "هذا الاختبار غير متاح حالياً.");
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

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (!quiz) return;
    setErrorBanner(null);

    for (const q of quiz.questions) {
      if (!answers[String(q.id)]) {
        setErrorBanner("يرجى الإجابة على جميع الأسئلة.");
        return;
      }
    }

    setSubmitting(true);
    try {
      const { status, body } = await apiRequest<SubmitResult>(`/stories/${params.id}/quiz/submit`, {
        method: "POST",
        body: JSON.stringify({ attempt_id: attemptId, answers }),
      });

      if (status === 200 && body.success && body.data) {
        setResult(body.data);
      } else {
        setErrorBanner(body.message || "تعذر إرسال الإجابات.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <>
      <PortalTopbar badgesCount={result?.badges_count} />
      <main className="flex-1 max-w-3xl mx-auto w-full p-6 space-y-5">
        <div className="flex items-center justify-between">
          <Link href={`/stories/${params.id}`} className="text-sm text-primary font-bold hover:underline">
            ← العودة إلى القصة
          </Link>
          <Link href="/attempts" className="text-sm text-secondary font-bold hover:underline">
            سجل المحاولات
          </Link>
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm">
            {errorBanner}
          </div>
        )}

        {loading ? (
          <div className="bg-surface-card border border-border-default rounded-xl h-64 animate-pulse" />
        ) : !quiz ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            هذا الاختبار غير متاح حالياً.
          </div>
        ) : (
          <div className="space-y-5">
            <div className="bg-surface-card border border-border-default rounded-xl p-5 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h1 className="font-heading font-bold text-xl text-primary">
                  اختبار: {quiz.story_title}
                </h1>
                <p className="text-xs text-text-secondary">
                  المحاولات السابقة: {quiz.attempts_count} · أعلى نتيجة: {quiz.highest_score} / {quiz.max_score}
                </p>
              </div>
            </div>

            {result && (
              <div className="space-y-3">
                <div className="bg-emerald-50 border border-emerald-200 rounded-xl p-5 space-y-1">
                  <div className="font-heading font-bold text-lg text-status-success">
                    نتيجتك: {result.score} من {result.max_score} ({result.percentage}%)
                  </div>
                  <div className="text-sm text-text-secondary">
                    أعلى نتيجة مسجلة: {result.highest_score} / {result.max_score} · إجمالي المحاولات: {result.attempts_count}
                  </div>
                </div>

                {result.newly_awarded_badges && result.newly_awarded_badges.length > 0 && (
                  <div className="bg-amber-50 border border-amber-300 rounded-xl p-4 space-y-2">
                    <div className="font-heading font-bold text-amber-800">
                      🎉 تهانينا! لقد حصلت على وسام جديد:
                    </div>
                    <div className="flex flex-wrap gap-2">
                      {result.newly_awarded_badges.map((badge) => (
                        <span
                          key={badge.id}
                          className="inline-flex items-center gap-1.5 bg-white border border-amber-200 px-3 py-1 rounded-full text-sm font-bold text-amber-900"
                        >
                          🏅 {badge.name}
                        </span>
                      ))}
                    </div>
                    <div>
                      <Link href="/badges" className="text-xs font-bold text-primary hover:underline">
                        عرض جميع الأوسمة ←
                      </Link>
                    </div>
                  </div>
                )}
              </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-4">
              {quiz.questions.map((q, idx) => (
                <div key={q.id} className="bg-surface-card border border-border-default rounded-xl p-5 space-y-3">
                  <div className="flex items-center justify-between gap-2">
                    <h2 className="font-bold text-base">
                      {idx + 1}. {q.question_text}
                    </h2>
                    <span className="bg-primary/10 text-primary text-xs font-bold px-2.5 py-0.5 rounded-full">
                      {q.question_type === "mcq" ? "MCQ" : "T&F"}
                    </span>
                  </div>

                  <div className="space-y-2 text-sm">
                    {q.options.map((opt) => (
                      <label
                        key={opt}
                        className="flex items-center gap-3 p-3 border border-border-default rounded-lg cursor-pointer hover:bg-surface-subtle"
                      >
                        <input
                          type="radio"
                          name={`q_${q.id}`}
                          value={opt}
                          checked={answers[String(q.id)] === opt}
                          onChange={() => setAnswers((prev) => ({ ...prev, [String(q.id)]: opt }))}
                        />
                        <span>{opt}</span>
                      </label>
                    ))}
                  </div>
                </div>
              ))}

              <div className="flex justify-end">
                <button
                  type="submit"
                  disabled={submitting}
                  className="bg-primary hover:bg-primary-hover disabled:opacity-60 text-white font-bold px-6 py-2.5 rounded-lg"
                >
                  {submitting ? "جاري التصحيح..." : "إرسال الإجابات"}
                </button>
              </div>
            </form>
          </div>
        )}
      </main>
    </>
  );
}

export default function QuizPage() {
  return (
    <Suspense
      fallback={
        <main className="flex-1 max-w-3xl mx-auto w-full p-6">
          <div className="bg-surface-card border border-border-default rounded-xl h-64 animate-pulse" />
        </main>
      }
    >
      <QuizRunnerContent />
    </Suspense>
  );
}
