import { cn } from "@/lib/utils";

export function Input({ className, ...props }) {
  return <input className={cn("ui-input", className)} {...props} />;
}
export function Textarea({ className, ...props }) {
  return (
    <textarea className={cn("ui-input ui-textarea", className)} {...props} />
  );
}
export function Select({ className, ...props }) {
  return <select className={cn("ui-input ui-select", className)} {...props} />;
}
