import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { post } from "@/lib/api";
import { __ } from "@/lib/utils";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
} from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/input";
import { Spinner } from "@/components/common";

export const actionLabels = {
  approved: __("Approve return"),
  rejected: __("Reject return"),
  received: __("Mark received"),
  completed: __("Complete return"),
};

export function ActionDialog({ target, view, onClose }) {
  const [explanation, setExplanation] = useState("");
  const queryClient = useQueryClient();
  const needsExplanation =
    target === "rejected" ||
    (target === "completed" && view.status === "received");
  const label =
    target === "completed" && view.status === "received"
      ? __("Close without refund")
      : actionLabels[target];
  const mutation = useMutation({
    mutationFn: () =>
      post(`returns/${view.id}/actions`, {
        target,
        version: view.version,
        [target === "rejected" ? "reason" : "resolution"]: explanation,
      }),
    onSuccess: () => {
      toast.success(__("Return updated."));
      queryClient.invalidateQueries({ queryKey: ["return", String(view.id)] });
      queryClient.invalidateQueries({ queryKey: ["returns"] });
      queryClient.invalidateQueries({ queryKey: ["bootstrap"] });
      setExplanation("");
      onClose();
    },
    onError: (error) => {
      if (error.status === 409)
        queryClient.invalidateQueries({
          queryKey: ["return", String(view.id)],
        });
    },
  });
  const close = () => {
    if (!mutation.isPending) {
      setExplanation("");
      mutation.reset();
      onClose();
    }
  };
  return (
    <Dialog open={!!target} onOpenChange={(open) => !open && close()}>
      <DialogContent busy={mutation.isPending}>
        <DialogTitle>{label}</DialogTitle>
        <DialogDescription>
          {target === "approved"
            ? __(
                "Your customer will receive the return address and instructions. No refund is issued at this step.",
              )
            : target === "received"
              ? __(
                  "Confirm that the requested products have arrived. You can review a refund after receiving them.",
                )
              : needsExplanation
                ? __(
                    "Explain the decision below. This message is visible to the customer.",
                  )
                : __(
                    "Close this return. This action does not issue a payment or restock products.",
                  )}
        </DialogDescription>
        <form
          onSubmit={(event) => {
            event.preventDefault();
            mutation.mutate();
          }}
        >
          {needsExplanation && (
            <div className="field">
              <label htmlFor="action-explanation">
                {__("Customer-visible explanation")}
              </label>
              <Textarea
                id="action-explanation"
                value={explanation}
                onChange={(event) => setExplanation(event.target.value)}
                required
                maxLength={5000}
                rows={4}
              />
            </div>
          )}
          {mutation.error && (
            <p role="alert" className="field-error">
              {mutation.error.message}
            </p>
          )}
          <div className="dialog-actions">
            <Button
              variant="outline"
              onClick={close}
              disabled={mutation.isPending}
            >
              {__("Cancel")}
            </Button>
            <Button
              type="submit"
              disabled={mutation.isPending}
              variant={target === "rejected" ? "destructive" : "default"}
            >
              {mutation.isPending && <Spinner />}
              {label}
            </Button>
          </div>
        </form>
      </DialogContent>
    </Dialog>
  );
}
