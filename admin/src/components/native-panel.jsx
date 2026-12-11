import { useState } from "react";
import {
  Dialog,
  DialogContent,
  DialogTitle,
  DialogDescription,
} from "./ui/dialog";
import { Button } from "./ui/button";
import { __ } from "@/lib/utils";

// HTML comes exclusively from capability-checked, escaped PHP templates. Never pass customer input here.
export function NativePanel({ html, className = "" }) {
  const [pending, setPending] = useState(null);
  const confirm = (event) => {
    const form = event.target;
    if (!form.matches("form[data-confirm]") || form.dataset.approved === "true")
      return;
    event.preventDefault();
    setPending({
      form,
      submitter: event.nativeEvent.submitter,
      message: form.dataset.confirm,
    });
  };
  const submit = () => {
    const { form, submitter } = pending;
    form.dataset.approved = "true";
    setPending(null);
    form.requestSubmit(submitter || undefined);
  };
  if (!html) return null;
  return (
    <>
      <div
        className={`native-panel ${className}`}
        onSubmitCapture={confirm}
        dangerouslySetInnerHTML={{ __html: html }}
      />
      <Dialog
        open={!!pending}
        onOpenChange={(open) => !open && setPending(null)}
      >
        <DialogContent>
          <DialogTitle>{__("Confirm your action")}</DialogTitle>
          <DialogDescription>{pending?.message}</DialogDescription>
          <div className="dialog-actions">
            <Button variant="outline" onClick={() => setPending(null)}>
              {__("Cancel")}
            </Button>
            <Button onClick={submit}>{__("Confirm action")}</Button>
          </div>
        </DialogContent>
      </Dialog>
    </>
  );
}
