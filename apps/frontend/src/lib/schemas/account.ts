import { z } from "zod";

export const profileUpdateSchema = z.object({
  username: z
    .string()
    .trim()
    .min(3, "يجب أن يتكون اسم المستخدم من 3 أحرف على الأقل.")
    .max(50, "يجب ألا يتجاوز اسم المستخدم 50 حرفاً."),
  phone: z
    .string()
    .trim()
    .min(6, "يرجى إدخال رقم هاتف صحيح.")
    .max(20, "رقم الهاتف طويل جداً.")
    .refine(
      (val) => {
        const normalized = val.replace(/\s+/g, "");
        return !normalized.startsWith("+972") && !normalized.startsWith("00972");
      },
      { message: "عذراً، هذا الرمز غير مدعوم في المنصة." }
    ),
});

export const passwordUpdateSchema = z
  .object({
    current_password: z.string().min(1, "كلمة المرور الحالية مطلوبة."),
    password: z.string().min(8, "يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل."),
    password_confirmation: z.string().min(1, "تأكيد كلمة المرور مطلوب."),
  })
  .refine((data) => data.password === data.password_confirmation, {
    path: ["password_confirmation"],
    message: "تأكيد كلمة المرور الجديدة غير متطابق.",
  });
