import { z } from "zod";

export function calculateDynamicAge(dobString: string): { age: number | null; ageGroup: string | null } {
  if (!dobString) return { age: null, ageGroup: null };
  const dob = new Date(dobString);
  if (Number.isNaN(dob.getTime())) return { age: null, ageGroup: null };

  const today = new Date();
  let age = today.getFullYear() - dob.getFullYear();
  const m = today.getMonth() - dob.getMonth();
  if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
    age--;
  }

  if (age < 0) return { age: null, ageGroup: null };
  const ageGroup = age <= 9 ? "5-9" : age <= 12 ? "10-12" : "13-15";
  return { age, ageGroup };
}

export const childSchema = z.object({
  name: z
    .string()
    .trim()
    .min(1, "اسم الطفل مطلوب.")
    .max(50, "اسم الطفل يجب ألا يتجاوز 50 حرفاً."),
  date_of_birth: z
    .string()
    .min(1, "تاريخ الميلاد مطلوب.")
    .refine((val) => {
      const dob = new Date(val);
      return !Number.isNaN(dob.getTime()) && dob <= new Date();
    }, "تاريخ الميلاد غير صالح.")
    .refine((val) => {
      const { age } = calculateDynamicAge(val);
      return age !== null && age >= 5 && age <= 15;
    }, "العمر يجب أن يكون بين 5 و 15 سنة."),
  gender: z.enum(["male", "female"], { message: "يرجى تحديد النوع." }),
});

export type ChildInput = z.infer<typeof childSchema>;
