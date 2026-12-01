import { z } from "zod";

export const normalizePhone = (raw: string): string => raw.replace(/\s+/g, "").trim();

export const registerSchema = z
  .object({
    username: z
      .string()
      .trim()
      .min(1, "اسم المستخدم مطلوب.")
      .max(50, "اسم المستخدم يجب ألا يتجاوز 50 حرفاً."),
    phone: z
      .string()
      .transform(normalizePhone)
      .refine((val) => val.length > 0, "رقم الهاتف مطلوب.")
      .refine(
        (val) => !val.startsWith("+972") && !val.startsWith("00972"),
        "عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها."
      ),
    password: z
      .string()
      .min(8, "الرقم السري يجب أن يكون 8 أحرف على الأقل."),
    password_confirmation: z.string().min(1, "تأكيد الرقم السري مطلوب."),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "تأكيد الرقم السري غير متطابق.",
    path: ["password_confirmation"],
  });

export const verifyOtpSchema = z.object({
  phone: z.string().transform(normalizePhone).refine((val) => val.length > 0, "رقم الهاتف مطلوب."),
  code: z.string().trim().length(6, "رمز التحقق يجب أن يتكون من 6 أرقام."),
});

const phoneNotBlocked = (val: string) =>
  !val.startsWith("+972") && !val.startsWith("00972");

export const loginSchema = z.object({
  identifier: z
    .string()
    .trim()
    .transform((v) => (v.startsWith("+") || /^\d[\d\s]+$/.test(v) ? normalizePhone(v) : v))
    .refine((v) => v.length > 0, "رقم الهاتف أو اسم المستخدم مطلوب.")
    .refine(phoneNotBlocked, "عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها."),
  password: z.string().min(1, "الرقم السري مطلوب."),
});

export const forgotPasswordSchema = z.object({
  phone: z
    .string()
    .transform(normalizePhone)
    .refine((v) => v.length > 0, "رقم الهاتف مطلوب.")
    .refine(phoneNotBlocked, "عذراً، أرقام الهواتف التي تبدأ بـ +972 غير مسموح بها."),
});

export const resetPasswordSchema = z
  .object({
    phone: z.string().transform(normalizePhone).refine((v) => v.length > 0, "رقم الهاتف مطلوب."),
    code: z.string().trim().length(6, "رمز التحقق يجب أن يتكون من 6 أرقام."),
    password: z.string().min(8, "الرقم السري يجب أن يكون 8 أحرف على الأقل."),
    password_confirmation: z.string().min(1, "تأكيد الرقم السري مطلوب."),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "تأكيد الرقم السري غير متطابق.",
    path: ["password_confirmation"],
  });

export type RegisterInput = z.infer<typeof registerSchema>;
export type VerifyOtpInput = z.infer<typeof verifyOtpSchema>;
export type LoginInput = z.infer<typeof loginSchema>;
