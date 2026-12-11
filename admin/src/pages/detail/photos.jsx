import { useState } from "react";
import { ChevronLeft, ChevronRight, ImageOff, Maximize2 } from "lucide-react";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
} from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { __ } from "@/lib/utils";

export function Photos({ photos }) {
  const [index, setIndex] = useState(null);
  const [failed, setFailed] = useState(false);
  const show = (next) => {
    setFailed(false);
    setIndex(next);
  };
  if (!photos.length) return null;
  return (
    <div className="evidence">
      <h3>
        {__("Customer photos")}
        <span>{photos.length}</span>
      </h3>
      <div className="photo-thumbnails">
        {photos.map((url, i) => (
          <button
            key={url}
            onClick={() => show(i)}
            aria-label={`${__("View evidence photo")} ${i + 1}`}
          >
            <img
              src={url}
              alt={`${__("Customer evidence")} ${i + 1}`}
              loading="lazy"
            />
            <span>
              <Maximize2 size={16} aria-hidden="true" />
            </span>
          </button>
        ))}
      </div>
      <Dialog
        open={index !== null}
        onOpenChange={(open) => !open && setIndex(null)}
      >
        <DialogContent
          className="photo-dialog"
          onKeyDown={(event) => {
            if (event.key === "ArrowLeft" && index > 0) show(index - 1);
            if (event.key === "ArrowRight" && index < photos.length - 1)
              show(index + 1);
          }}
        >
          <DialogTitle>
            {__("Customer evidence")} {index + 1} / {photos.length}
          </DialogTitle>
          <DialogDescription className="sr-only">
            {__("Use the arrow keys to browse photos. Press Escape to close.")}
          </DialogDescription>
          <div className="photo-stage">
            {failed ? (
              <p role="alert">
                <ImageOff size={28} />
                {__("This photo could not be loaded.")}
              </p>
            ) : (
              index !== null && (
                <img
                  key={index}
                  src={photos[index]}
                  alt={`${__("Customer evidence")} ${index + 1}`}
                  onError={() => setFailed(true)}
                />
              )
            )}
          </div>
          <div className="photo-navigation">
            <Button
              variant="outline"
              disabled={index === 0}
              onClick={() => show(index - 1)}
            >
              <ChevronLeft />
              {__("Previous")}
            </Button>
            <Button
              variant="outline"
              disabled={index === photos.length - 1}
              onClick={() => show(index + 1)}
            >
              {__("Next")}
              <ChevronRight />
            </Button>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  );
}
