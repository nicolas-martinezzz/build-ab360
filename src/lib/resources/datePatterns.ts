import { getDateLocale } from "@/lib/dateFormat";

/**
 * The 15th of each month of 2000, written the way formatArticleDate writes a
 * date in this locale. The PHP page renderer swaps day and year into them.
 * Built in UTC so the build machine's zone cannot move the day.
 */
export const buildDatePatterns = (locale: string): string[] =>
  Array.from({ length: 12 }, (_, month) =>
    new Date(Date.UTC(2000, month, 15, 12)).toLocaleDateString(getDateLocale(locale), {
      day: "numeric",
      month: "long",
      year: "numeric",
      timeZone: "UTC",
    }),
  );
