import { clsx } from "clsx";
import { twMerge } from "tailwind-merge";
import { __ as translate } from "@wordpress/i18n";

export function cn(...inputs) {
  return twMerge(clsx(inputs));
}
export function __(text) {
  return translate(text, "syzenlabs-order-return-for-woocommerce");
}
export function initials(name = "") {
  return (
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part[0])
      .join("")
      .toUpperCase() || "?"
  );
}
export function money(amount, currency) {
  try {
    return new Intl.NumberFormat(document.documentElement.lang || "en", {
      style: "currency",
      currency,
    }).format(amount);
  } catch {
    return `${currency} ${Number(amount).toFixed(2)}`;
  }
}
